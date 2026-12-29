<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kurslar faqat kirgan odamga ochiladi. Kirgach, odam ochmoqchi bo'lgan sahifasiga qaytadi.
 * Panelga kirgan xodim ham o'tadi: u kursni saytda qanday ko'rinishini tekshiradi.
 */
class RequireSignIn
{
    public function handle(Request $request, Closure $next): Response
    {
        if (Auth::guard('web')->check() || Auth::guard('moonshine')->user()?->canUsePanel()) {
            return $next($request);
        }

        // Fayl sahifa emas: kirgandan keyin odam videoning o'ziga tushib qolmasin.
        abort_if($request->routeIs('lesson-files.*', 'books.*'), 403);

        return redirect()->guest(route('login'))->with('status', __('site.sign_in_first'));
    }
}
