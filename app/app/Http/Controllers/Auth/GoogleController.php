<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AfterSignIn;
use App\Support\JoinIntent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Socialite\Contracts\User as GoogleUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as HttpRedirect;
use Throwable;

/** Google hisobi orqali kirish. Kalitlar ildizdagi .env faylida: GOOGLE_CLIENT_ID va GOOGLE_CLIENT_SECRET. */
class GoogleController extends Controller
{
    public static function isReady(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function redirect(Request $request): HttpRedirect
    {
        abort_unless(self::isReady(), 404);
        JoinIntent::remember($request);

        return Socialite::driver('google')->with(['prompt' => 'select_account'])->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        abort_unless(self::isReady(), 404);

        // Odam Google oynasida "Bekor qilish"ni bosdi.
        if ($request->has('error')) {
            return $this->refuse('google_failed');
        }

        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            if (! $e instanceof InvalidStateException) {
                report($e);
            }

            return $this->refuse('google_failed');
        }

        // Tasdiqlanmagan email bilan birovning hisobiga kirib bo'lmasin.
        if (! $google->getId() || ! $google->getEmail() || ($google->getRaw()['email_verified'] ?? false) !== true) {
            return $this->refuse('google_failed');
        }

        $user = DB::transaction(fn () => $this->account($google));

        if (! $user) {
            return $this->refuse('google_failed');
        }
        if ($user->isBlocked()) {
            return $this->refuse('blocked');
        }
        if (! $user->isLearner()) {
            return $this->refuse('google_staff');
        }

        Auth::guard('web')->login($user, remember: true);
        $request->session()->regenerate();

        return AfterSignIn::redirect($request);
    }

    private function account(GoogleUser $google): ?User
    {
        if ($known = User::query()->where('google_id', $google->getId())->first()) {
            return $known;
        }

        $email = Str::lower($google->getEmail());
        $user = User::query()->where('email', $email)->lockForUpdate()->first();

        if (! $user) {
            $raw = $google->getRaw();
            $user = new User([
                'name' => Str::limit($raw['given_name'] ?? $google->getName() ?? Str::before($email, '@'), 255, ''),
                'surname' => Str::limit($raw['family_name'] ?? '', 255, ''),
                'email' => $email,
                'password' => Str::random(40),
            ]);
            $user->forceFill(['google_id' => $google->getId(), 'email_verified_at' => now(), 'locale' => app()->getLocale()])->save();

            return $user;
        }

        // Xodim va bloklangan odamning hisobi o'zgarmaydi, ular callback() ichida qaytariladi.
        if (! $user->isLearner() || $user->isBlocked()) {
            return $user;
        }
        if ($user->google_id !== null) {
            return null;
        }

        // Email tasdiqlanmagan bo'lsa, hisobni boshqa odam ochgan bo'lishi mumkin: uning paroli va seanslari bekor qilinadi.
        if ($user->email_verified_at === null) {
            $user->password = Str::random(40);
            $user->email_verified_at = now();
            $user->setRememberToken(Str::random(60));
            $user->endSessions();
        }
        $user->forceFill(['google_id' => $google->getId()])->save();

        return $user;
    }

    private function refuse(string $message): RedirectResponse
    {
        return redirect()->route('login')->with('status', __("site.{$message}"));
    }
}
