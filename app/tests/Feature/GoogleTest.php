<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class GoogleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => 'sinov', 'services.google.client_secret' => 'sinov']);
    }

    private function comeBack(array $data = [])
    {
        $raw = ['sub' => '1001', 'email' => 'Ali@Gmail.com', 'email_verified' => true, 'given_name' => 'Ali', 'family_name' => 'Valiyev', ...$data];
        Socialite::fake('google', (new GoogleUser)->setRaw($raw)->map(['id' => $raw['sub'], 'name' => 'Ali Valiyev', 'email' => $raw['email']]));

        return $this->get('/google/qaytish');
    }

    public function test_button_works_only_when_keys_are_set(): void
    {
        $this->get('/kirish')->assertInertia(fn (Assert $page) => $page->where('hasGoogle', true));
        $location = $this->get('/google')->assertRedirect()->headers->get('Location');
        $this->assertStringStartsWith('https://accounts.google.com/', $location);
        $this->assertStringContainsString(urlencode(url('/google/qaytish')), $location);

        config(['services.google.client_secret' => '']);
        $this->get('/kirish')->assertInertia(fn (Assert $page) => $page->where('hasGoogle', false));
        $this->get('/google')->assertNotFound();
        $this->get('/google/qaytish')->assertNotFound();
    }

    public function test_new_learner_is_created_once_and_joins_the_chosen_course(): void
    {
        $course = Course::factory()->create();
        $lesson = $course->modules()->create(['title' => 'Kirish'])->lessons()->create(['title' => 'Bir']);

        $this->get("/google?kurs={$course->slug}");
        $this->comeBack()->assertRedirect("/kurslar/{$course->slug}/qoshilish");
        $this->get("/kurslar/{$course->slug}/qoshilish")->assertRedirect("/kurslar/{$course->slug}/darslar/{$lesson->id}");

        $user = User::query()->where('email', 'ali@gmail.com')->sole();
        $this->assertAuthenticatedAs($user, 'web');
        $this->assertSame(['ali@gmail.com', 'Ali', 'Valiyev', UserRole::Learner], [$user->email, $user->name, $user->surname, $user->role]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(1, Enrollment::count());

        $this->post('/chiqish');
        $this->comeBack(['email' => 'yangi@gmail.com'])->assertRedirect('/mening-kurslarim');
        $this->assertSame(1, User::query()->whereNotNull('google_id')->count());
    }

    public function test_foreign_link_alone_does_not_enroll(): void
    {
        $course = Course::factory()->create();

        $this->actingAs(User::factory()->create(), 'web')->get("/kurslar/{$course->slug}/qoshilish")->assertRedirect("/kurslar/{$course->slug}");
        $this->assertSame(0, Enrollment::count());
    }

    public function test_existing_account_is_linked_and_unconfirmed_password_is_dropped(): void
    {
        $known = User::factory()->create(['email' => 'ali@gmail.com']);
        $this->comeBack()->assertRedirect('/kurslar');
        $this->assertSame('1001', $known->fresh()->google_id);
        $this->assertTrue(Hash::check('password', $known->fresh()->password));
        $this->post('/chiqish');

        // Birov shu email bilan oldindan hisob ochib qo'ygan bo'lsa, uning paroli ishlamay qoladi.
        $taken = User::factory()->unverified()->create(['email' => 'vali@gmail.com']);
        $this->comeBack(['sub' => '1002', 'email' => 'vali@gmail.com']);
        $this->assertAuthenticatedAs($taken, 'web');
        $this->assertFalse(Hash::check('password', $taken->fresh()->password));
        $this->assertNotNull($taken->fresh()->email_verified_at);
        $this->post('/chiqish');

        // Boshqa Google hisobi bog'langan odamning hisobiga kirib bo'lmaydi.
        $this->comeBack(['sub' => '1003', 'email' => 'vali@gmail.com'])->assertRedirect('/kirish');
        $this->assertGuest('web');
    }

    public function test_staff_blocked_unconfirmed_and_cancelled_are_refused(): void
    {
        $staff = User::factory()->create(['email' => 'ali@gmail.com', 'role' => UserRole::Admin]);
        $this->comeBack()->assertRedirect('/kirish')->assertSessionHas('status', __('site.google_staff'));
        $this->assertNull($staff->fresh()->google_id);

        User::factory()->create(['email' => 'vali@gmail.com'])->forceFill(['blocked_at' => now()])->save();
        $this->comeBack(['sub' => '2', 'email' => 'vali@gmail.com'])->assertSessionHas('status', __('site.blocked'));
        $this->comeBack(['sub' => '3', 'email' => 'yangi@gmail.com', 'email_verified' => false])->assertSessionHas('status', __('site.google_failed'));
        $this->get('/google/qaytish?error=access_denied')->assertRedirect('/kirish')->assertSessionHas('status', __('site.google_failed'));

        $this->assertGuest('web');
        $this->assertGuest('moonshine');
        $this->assertSame(2, User::count());
    }

    public function test_email_registration_also_joins_the_course_and_skips_letters_without_mail_service(): void
    {
        config(['mail.default' => 'log']);
        $course = Course::factory()->create();
        $lesson = $course->modules()->create(['title' => 'Kirish'])->lessons()->create(['title' => 'Bir']);

        $this->get("/royxatdan-otish?kurs={$course->slug}")->assertOk();
        $this->followingRedirects()->post('/royxatdan-otish', [
            'name' => 'Ali', 'surname' => 'Valiyev', 'email' => 'ali@example.com', 'password' => 'maxfiy-soz', 'password_confirmation' => 'maxfiy-soz',
        ])->assertInertia(fn (Assert $page) => $page->component('Learning/Lesson')->where('lesson.id', $lesson->id));

        $this->assertSame(1, Enrollment::count());
        $this->assertNull(User::query()->where('email', 'ali@example.com')->sole()->email_verified_at);
        config(['mail.default' => 'smtp']);
        $this->get('/mening-kurslarim')->assertRedirect('/email-tasdiqlash');
    }
}
