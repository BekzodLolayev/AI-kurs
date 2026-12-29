<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('Auth/ForgotPassword');
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);

        Password::sendResetLink(['email' => Str::lower(trim($data['email']))]);

        // Javob doim bir xil: bu email ro'yxatda borligi oshkor bo'lmaydi.
        return back()->with('status', __('site.reset_sent'));
    }

    public function edit(Request $request, string $token): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $token,
            'email' => $request->string('email')->toString(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', PasswordRule::min(8), 'max:255', 'confirmed'],
        ]);
        $data['email'] = Str::lower(trim($data['email']));

        $status = Password::reset($data, function (User $user, string $password) {
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            // Havola shu pochtaga kelgan, demak manzil ham tasdiqlangan.
            $user->email_verified_at ??= now();
            $user->save();
            $user->endSessions();
        });

        if ($status !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __('passwords.token')]);
        }

        return redirect()->route('login')->with('status', __($status));
    }
}
