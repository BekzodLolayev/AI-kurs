<?php

namespace App\Models\Concerns;

use App\Http\Middleware\SetLocale;
use Illuminate\Database\Eloquent\Builder;

/**
 * Matn ustuni o'zbekcha, tarjimalari yonida: title, title_ru, title_en.
 * Yangi til uchun shu ustunlar, #[Fillable] va config/moonshine.php dagi "locales" to'ldiriladi.
 */
trait Translatable
{
    /** @return array<string, string> til kodi => ustun qo'shimchasi, asosiy tilniki bo'sh */
    public static function languageSuffixes(): array
    {
        return collect(config('moonshine.locales'))
            ->map(fn (string $name, string $code) => $code === SetLocale::DEFAULT ? '' : "_{$code}")
            ->all();
    }

    /** Joriy tildagi matn. Tarjimasi kiritilmagan bo'lsa, o'zbekchasi. */
    public function translated(string $column): ?string
    {
        $suffix = self::languageSuffixes()[app()->getLocale()] ?? '';

        return $this->getAttribute($column.$suffix) ?: $this->getAttribute($column);
    }

    /** Ustunning hamma tildagi nomlari. @return list<string> */
    public static function translatedColumns(string ...$columns): array
    {
        return collect($columns)
            ->crossJoin(array_values(self::languageSuffixes()))
            ->map(fn (array $pair) => implode('', $pair))
            ->all();
    }

    /** Hamma tildan qidiradi. @param Builder<static> $query */
    public function scopeWhereTextLike(Builder $query, string $word, string ...$columns): void
    {
        $query->where(function (Builder $q) use ($word, $columns) {
            foreach (self::translatedColumns(...$columns) as $column) {
                $q->orWhereLike($column, "%{$word}%");
            }
        });
    }
}
