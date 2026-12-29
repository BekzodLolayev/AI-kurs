<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use App\MoonShine\Resources\UserResource;
use App\Notifications\ChoosePassword;
use App\Notifications\ConfirmEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AccountTest extends TestCase
{
    use RefreshDatabase;

    private const NEW = ['name' => 'Ali', 'surname' => 'Valiyev', 'email' => ' Ali@Example.com ', 'password' => 'maxfiy-soz', 'password_confirmation' => 'maxfiy-soz'];

    public function test_registration_creates_unverified_learner_and_link_confirms_email(): void
    {
        Notification::fake();

        $this->post('/royxatdan-otish', [...self::NEW, 'role' => 'admin', 'email_verified_at' => now()])->assertRedirect('/email-tasdiqlash');

        $user = User::sole();
        $this->assertSame('ali@example.com', $user->email);
        $this->assertSame(UserRole::Learner, $user->fresh()->role);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->get('/mening-kurslarim')->assertRedirect('/email-tasdiqlash');

        $url = null;
        Notification::assertSentTo($user, ConfirmEmail::class, function (ConfirmEmail $mail) use ($user, &$url) {
            $url = $mail->toMail($user)->actionUrl;

            return true;
        });
        $this->get(preg_replace('/signature=\w{5}/', 'signature=00000', $url));
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->get($url)->assertRedirect('/mening-kurslarim');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_registration_rejects_bad_input(): void
    {
        User::factory()->create(['email' => 'ali@example.com']);

        $this->post('/royxatdan-otish', [...self::NEW, 'surname' => '', 'password' => 'qisqa'])->assertSessionHasErrors(['surname', 'email', 'password']);
        $this->assertGuest('web');
    }

    public function test_learner_logs_in_and_out(): void
    {
        $user = User::factory()->create(['email' => 'ali@example.com']);

        $this->post('/kirish', ['email' => 'ALI@example.com', 'password' => 'xato'])->assertSessionHasErrors('email');
        $this->post('/kirish', ['email' => 'ALI@example.com', 'password' => 'password'])->assertRedirect('/kurslar');
        $this->assertAuthenticatedAs($user, 'web');
        $this->post('/chiqish')->assertRedirect('/');
        $this->assertGuest('web');
    }

    public function test_nobody_reaches_the_panel_through_the_site(): void
    {
        $course = Course::factory()->create();

        foreach (UserRole::cases() as $role) {
            $user = User::factory()->create(['role' => $role]);

            $this->get('/admin')->assertRedirect();
            $this->post('/kirish', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/kurslar');
            $this->assertAuthenticatedAs($user, 'web');
            $this->assertGuest('moonshine');
            $this->get('/kurslar')->assertOk();
            $this->get('/admin')->assertRedirect(url('/admin/login'));

            // Kursga yozilgach, keyingi safar o'z kurslariga tushadi.
            $this->post("/kurslar/{$course->slug}/yozilish")->assertRedirect();
            $this->get('/kirish')->assertRedirect('/mening-kurslarim');
            $this->post('/chiqish');
        }
        $this->assertSame(count(UserRole::cases()), $course->enrollments()->count());
    }

    public function test_registration_after_opening_the_panel_stays_on_the_site(): void
    {
        config(['mail.default' => 'log']);

        $this->get('/admin')->assertRedirect();
        $this->post('/royxatdan-otish', self::NEW)->assertRedirect('/email-tasdiqlash');
        $this->get('/email-tasdiqlash')->assertRedirect('/kurslar');
        $this->get('/kurslar')->assertOk();
        $this->assertGuest('moonshine');

        // Administrator uni foydalanuvchilar ro'yxatida tinglovchi sifatida ko'radi.
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]), 'moonshine')
            ->get(app(UserResource::class)->getIndexPageUrl(['query-tag' => 'learner']))
            ->assertOk()->assertSee('ali@example.com')->assertSee('Tinglovchi');
    }

    public function test_blocked_user_cannot_log_in_and_is_logged_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user, 'web')->get('/mening-kurslarim')->assertOk();

        $user->forceFill(['blocked_at' => now()])->save();
        $this->get('/mening-kurslarim')->assertRedirect('/kirish');
        $this->assertGuest('web');
        $this->post('/kirish', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors(['email' => __('site.blocked')]);
        $this->assertGuest('web');
    }

    public function test_login_attempts_are_limited(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $i) {
            $this->post('/kirish', ['email' => $user->email, 'password' => 'xato']);
        }
        $this->post('/kirish', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }

    public function test_password_reset(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $known = $this->post('/parolni-tiklash', ['email' => $user->email])->assertSessionHasNoErrors()->getSession()->get('status');
        $unknown = $this->post('/parolni-tiklash', ['email' => 'yoq@example.com'])->assertSessionHasNoErrors()->getSession()->get('status');
        $this->assertSame($known, $unknown);

        $token = '';
        Notification::assertSentTo($user, ChoosePassword::class, function (ChoosePassword $mail) use ($user, &$token) {
            $this->get($mail->toMail($user)->actionUrl)->assertOk();
            $token = $mail->token;

            return true;
        });

        $data = ['email' => $user->email, 'password' => 'yangi-parol', 'password_confirmation' => 'yangi-parol'];
        $this->post('/yangi-parol', [...$data, 'token' => 'xato'])->assertSessionHasErrors('email');
        $this->post('/yangi-parol', [...$data, 'token' => $token])->assertRedirect('/kirish');
        $this->assertTrue(Hash::check('yangi-parol', $user->fresh()->password));
        $this->post('/yangi-parol', [...$data, 'token' => $token])->assertSessionHasErrors('email');
    }

    public function test_profile_changes_name_picture_and_password(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        $this->actingAs($user, 'web');

        $this->post('/profil', ['name' => 'Vali', 'surname' => 'Aliyev', 'email' => 'boshqa@example.com', 'avatar' => UploadedFile::fake()->image('men.png', 600, 400)])
            ->assertSessionHasNoErrors();
        $fresh = $user->fresh();
        $this->assertSame(['Vali', $user->email], [$fresh->name, $fresh->email]);
        Storage::disk('public')->assertExists($old = $fresh->avatar_path);
        $this->assertSame([256, 256], array_slice(getimagesize(Storage::disk('public')->path($old)), 0, 2));

        $this->post('/profil', ['name' => 'Vali', 'surname' => 'Aliyev', 'avatar' => UploadedFile::fake()->create('zarar.php', 5)])->assertSessionHasErrors('avatar');
        $this->post('/profil', ['name' => 'Vali', 'surname' => 'Aliyev', 'remove_avatar' => true])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($old);

        $new = ['password' => 'yangi-parol', 'password_confirmation' => 'yangi-parol'];
        $this->put('/profil/parol', [...$new, 'current_password' => 'xato'])->assertSessionHasErrors('current_password');
        $this->put('/profil/parol', [...$new, 'current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('yangi-parol', $user->fresh()->password));
    }
}
