<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Saytdan kirgan odam qayerga tushadi: ochmoqchi bo'lgan sahifasiga, bo'lmasa kurslarga.
 * Boshqaruv paneliga hech qachon: unga faqat /admin sahifasidan kiriladi.
 */
final class AfterSignIn
{
    public static function redirect(Request $request): RedirectResponse
    {
        $path = (string) parse_url((string) $request->session()->get('url.intended'), PHP_URL_PATH);

        if ($path === '/admin' || str_starts_with($path, '/admin/')) {
            $request->session()->forget('url.intended');
        }

        return redirect()->intended(self::home());
    }

    /** Hali kursga yozilmagan odamga bo'sh "Mening kurslarim" emas, katalog ochiladi. */
    public static function home(): string
    {
        return Auth::guard('web')->user()?->enrollments()->exists()
            ? route('learning.index')
            : route('courses.index');
    }
}
