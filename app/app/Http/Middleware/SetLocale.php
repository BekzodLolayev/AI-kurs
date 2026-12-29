<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sayt va boshqaruv panelining tili. Tanlov ?_lang=ru havolasidan keladi va
 * shu qurilmada (cookie) hamda foydalanuvchi hisobida eslab qolinadi.
 */
class SetLocale
{
    public const COOKIE = 'til';

    /** config('app.locale') emas: setLocale() uni so'rov davomida o'zgartirib yuboradi. */
    public const DEFAULT = 'uz';

    private const YEAR = 60 * 24 * 365;

    public function handle(Request $request, Closure $next): Response
    {
        $key = config('moonshine.locale_key');
        $user = Auth::guard('web')->user() ?? Auth::guard('moonshine')->user();
        $chosen = $this->supported($request->query($key));

        if ($chosen !== null) {
            Cookie::queue(self::COOKIE, $chosen, self::YEAR);
            $user?->rememberLocale($chosen);

            // Manzilda til qolib ketmasin: havolani olgan odamning tili o'zgarmasligi kerak.
            if ($request->isMethod('GET')) {
                $request->session()->reflash();

                return redirect()->to($request->fullUrlWithoutQuery($key));
            }
        }

        $locale = $chosen
            ?? $this->supported($request->cookie(self::COOKIE))
            ?? $this->supported($user?->locale)
            ?? self::DEFAULT;

        app()->setLocale($locale);
        moonshineConfig()->locale($locale);

        return $next($request);
    }

    private function supported(mixed $locale): ?string
    {
        return is_string($locale) && array_key_exists($locale, config('moonshine.locales')) ? $locale : null;
    }
}
