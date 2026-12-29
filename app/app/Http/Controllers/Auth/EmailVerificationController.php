<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AfterSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class EmailVerificationController extends Controller
{
    public function show(Request $request): Response|RedirectResponse
    {
        return $request->user('web')->hasVerifiedEmail()
            ? AfterSignIn::redirect($request)
            : Inertia::render('Auth/VerifyEmail', ['email' => $request->user('web')->email]);
    }

    public function send(Request $request): RedirectResponse
    {
        if (! $request->user('web')->hasVerifiedEmail()) {
            $request->user('web')->sendEmailVerificationNotification();
        }

        return back()->with('status', __('site.verify_sent'));
    }

    /** Xat boshqa qurilmada ochilishi mumkin, shuning uchun hisobga kirish talab qilinmaydi. */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = User::query()->find($id);

        if (! $request->hasValidSignature() || ! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->route('login')->with('status', __('site.verify_invalid'));
        }
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return Auth::guard('web')->id() === $user->id
            ? AfterSignIn::redirect($request)->with('status', __('site.verified'))
            : redirect()->route('login')->with('status', __('site.verified_login'));
    }
}
