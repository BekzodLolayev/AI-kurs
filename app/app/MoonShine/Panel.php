<?php

namespace App\MoonShine;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use MoonShine\Laravel\MoonShineAuth;

final class Panel
{
    public static function user(): ?User
    {
        $user = MoonShineAuth::getGuard()->user();

        return $user instanceof User ? $user : null;
    }

    public static function can(string $ability, mixed $target): bool
    {
        $user = self::user();

        return $user !== null && Gate::forUser($user)->allows($ability, $target);
    }

    /** Tugma yashirin bo'lsa ham so'rov yuborish mumkin, shuning uchun har bir amal shu yerda tekshiriladi. */
    public static function authorize(string $ability, mixed $target): void
    {
        // GET so'rovda CSRF himoyasi yo'q: begona saytdagi havola holatni o'zgartira olmasin.
        if (request()->isMethodSafe()) {
            throw ValidationException::withMessages(['access' => __('panel.error.forbidden')])->status(405);
        }

        if (! self::can($ability, $target)) {
            throw ValidationException::withMessages(['access' => __('panel.error.forbidden')])->status(403);
        }
    }
}
