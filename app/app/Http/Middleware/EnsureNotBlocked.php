<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Saytga kirgan odam bloklansa, keyingi so'rovdayoq chiqariladi. */
class EnsureNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = Auth::guard('web');

        if (! $guard->user()?->isBlocked()) {
            return $next($request);
        }

        $guard->logout();
        $request->session()->regenerate();

        return redirect()->route('login')->with('status', __('site.blocked'));
    }
}
