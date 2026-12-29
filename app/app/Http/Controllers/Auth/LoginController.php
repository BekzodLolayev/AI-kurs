<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\AfterSignIn;
use App\Support\JoinIntent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    private const PER_ACCOUNT = 5;

    private const PER_ADDRESS = 30;

    public function create(Request $request): Response
    {
        JoinIntent::remember($request);

        return Inertia::render('Auth/Login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['boolean'],
        ]);
        $email = Str::lower(trim($data['email']));
        $account = "login:{$email}|{$request->ip()}";
        $address = "login:{$request->ip()}";

        foreach ([$account => self::PER_ACCOUNT, $address => self::PER_ADDRESS] as $key => $limit) {
            if (RateLimiter::tooManyAttempts($key, $limit)) {
                throw ValidationException::withMessages([
                    'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($key)]),
                ]);
            }
        }

        if (! Auth::guard('web')->validate(['email' => $email, 'password' => $data['password']])) {
            RateLimiter::hit($account);
            RateLimiter::hit($address);

            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }

        RateLimiter::clear($account);
        $user = User::query()->where('email', $email)->firstOrFail();

        if ($user->isBlocked()) {
            throw ValidationException::withMessages(['email' => __('site.blocked')]);
        }

        // Rolidan qat'i nazar odam saytning o'ziga kiradi. Boshqaruv panelining kirish sahifasi alohida: /admin.
        Auth::guard('web')->login($user, (bool) ($data['remember'] ?? false));
        $request->session()->regenerate();

        if ($request->hasCookie(SetLocale::COOKIE)) {
            $user->rememberLocale(app()->getLocale());
        }

        return AfterSignIn::redirect($request);
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
