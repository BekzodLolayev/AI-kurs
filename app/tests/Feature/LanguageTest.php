<?php

namespace Tests\Feature;

use App\Http\Middleware\SetLocale;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use App\Notifications\ConfirmEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_is_in_uzbek_until_a_language_is_chosen(): void
    {
        $this->get('/')->assertOk()->assertSee('<html lang="uz">', false);
    }

    public function test_choosing_a_language_keeps_the_page_and_drops_the_parameter(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $this->get('/kurslar?q=ai&_lang=ru')
            ->assertRedirect(url('/kurslar?q=ai'))
            ->assertCookie(SetLocale::COOKIE, 'ru');

        $this->withCookie(SetLocale::COOKIE, 'ru')->get('/kurslar')->assertSee('<html lang="ru">', false);
    }

    public function test_unknown_language_is_ignored(): void
    {
        $this->get('/?_lang=de')->assertOk()->assertCookieMissing(SetLocale::COOKIE);
        $this->get('/?_lang[]=ru')->assertOk();
        $this->withCookie(SetLocale::COOKIE, '../en')->get('/')->assertSee('<html lang="uz">', false);
    }

    public function test_choice_is_saved_to_the_account_and_follows_the_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/profil?_lang=en')->assertRedirect(url('/profil'));
        $this->assertSame('en', $user->fresh()->locale);

        $this->flushSession();
        $this->actingAs($user->fresh())->get('/profil')->assertSee('<html lang="en">', false);
    }

    public function test_language_chosen_before_login_is_saved(): void
    {
        $user = User::factory()->create(['password' => 'sinov-parol-1']);

        $this->withCookie(SetLocale::COOKIE, 'ru')
            ->post('/kirish', ['email' => $user->email, 'password' => 'sinov-parol-1'])
            ->assertRedirect();

        $this->assertSame('ru', $user->fresh()->locale);
    }

    public function test_course_is_shown_and_found_in_the_chosen_language(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $course = Course::factory()->create([
            'title' => 'Neyron tarmoqlar', 'title_ru' => 'Нейронные сети', 'summary' => 'Qisqa tavsif', 'status' => 'published', 'published_at' => now(),
        ]);
        $module = $course->modules()->create(['title' => 'Kirish', 'title_ru' => 'Введение']);
        $module->lessons()->create(['title' => 'Birinchi dars', 'body' => 'Matn', 'body_ru' => 'Текст', 'is_preview' => true]);

        $this->withCookie(SetLocale::COOKIE, 'ru')->get("/kurslar/{$course->slug}")->assertInertia(fn (AssertableInertia $page) => $page
            ->where('course.title', 'Нейронные сети')
            ->where('course.summary', 'Qisqa tavsif')
            ->where('course.languages', ['uz', 'ru'])
            ->where('course.modules.0.title', 'Введение')
            ->where('course.modules.0.lessons.0.title', 'Birinchi dars'));
        $this->withCookie(SetLocale::COOKIE, 'ru')->get(route('lessons.show', [$course, $module->lessons()->sole()]))
            ->assertInertia(fn (AssertableInertia $page) => $page->where('lesson.html', "<p>Текст</p>\n"));
        $this->withCookie(SetLocale::COOKIE, 'uz')->get('/kurslar?q=Нейронные')
            ->assertInertia(fn (AssertableInertia $page) => $page->where('total', 1)->where('courses.0.title', 'Neyron tarmoqlar'));
    }

    public function test_server_messages_and_missing_page_use_the_language(): void
    {
        $this->withCookie(SetLocale::COOKIE, 'ru')
            ->post('/kirish', ['email' => 'a@example.com', 'password' => 'xato-parol'])
            ->assertSessionHasErrors(['email' => 'Неверный email или пароль.']);

        $this->withCookie(SetLocale::COOKIE, 'ru')->get('/bunday-sahifa-yoq')->assertNotFound()->assertSee('Страница не найдена');
    }

    public function test_mail_is_in_the_language_of_the_recipient(): void
    {
        Notification::fake();

        $this->withCookie(SetLocale::COOKIE, 'ru')->post('/royxatdan-otish', [
            'name' => 'Sinov', 'surname' => 'Tinglovchi', 'email' => 'yangi@example.com',
            'password' => 'sinov-parol-1', 'password_confirmation' => 'sinov-parol-1',
        ]);

        $user = User::where('email', 'yangi@example.com')->firstOrFail();
        Notification::assertSentTo($user, ConfirmEmail::class, fn ($n, $channels, $notifiable, $locale) => $locale === 'ru');
        $this->assertSame('uz', User::factory()->create()->preferredLocale());
    }

    public function test_category_name_is_translated_with_uzbek_fallback(): void
    {
        $this->actingAs(User::factory()->create(), 'web');
        $translated = Category::factory()->create(['name' => 'Dasturlash', 'name_ru' => 'Программирование']);
        Course::factory()->create(['category_id' => $translated->id]);

        $names = fn () => $this->get('/kurslar')->viewData('page')['props']['categories'][0]['name'];

        $this->assertSame('Dasturlash', $names());
        $this->withCookie(SetLocale::COOKIE, 'ru');
        $this->assertSame('Программирование', $names());
        $this->withCookie(SetLocale::COOKIE, 'en');
        $this->assertSame('Dasturlash', $names());
    }

    public function test_panel_follows_the_same_choice(): void
    {
        $admin = User::factory()->create()->forceFill(['role' => 'admin']);
        $admin->save();

        $this->actingAs($admin, 'moonshine')->get('/admin?_lang=ru')->assertRedirect(url('/admin'));
        $this->actingAs($admin->fresh(), 'moonshine')->get('/admin')->assertOk()->assertSee('Общие показатели');
    }

    /** @return array<string, array{string}> */
    public static function translations(): array
    {
        return ['ru' => ['ru'], 'en' => ['en']];
    }

    #[DataProvider('translations')]
    public function test_every_server_text_is_translated(string $locale): void
    {
        foreach (['panel', 'site', 'mail', 'auth', 'passwords', 'validation', 'pagination', 'moonshine::ui'] as $group) {
            $source = Arr::dot(trans($group, [], 'uz'));
            $target = Arr::dot(trans($group, [], $locale));

            foreach ($source as $key => $text) {
                $this->assertArrayHasKey($key, $target, "{$locale}: {$group}.{$key}");
                preg_match_all('/:[a-z_]+/', $text, $expected);
                preg_match_all('/:[a-z_]+/', $target[$key], $actual);

                if ($group === 'panel' || $group === 'mail' || $group === 'site') {
                    $this->assertEqualsCanonicalizing($expected[0], $actual[0], "{$locale}: {$group}.{$key}");
                }
            }
        }
    }
}
