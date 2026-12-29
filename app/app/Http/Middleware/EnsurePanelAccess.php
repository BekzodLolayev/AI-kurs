<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use MoonShine\Laravel\MoonShineAuth;
use Symfony\Component\HttpFoundation\Response;

/** Panel ichidagi odam bloklansa yoki roli olinsa, keyingi so'rovdayoq chiqariladi. */
class EnsurePanelAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $guard = MoonShineAuth::getGuard();

        if ($guard->user()?->canUsePanel()) {
            return $next($request);
        }

        $guard->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson()
            ? response()->json(['message' => __('panel.error.forbidden')], 403)
            : redirect(moonshineRouter()->to('login'));
    }
}
