<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/** Yangi yozuvga manzil (slug) beradi. Nom keyin o'zgarsa ham manzil o'zgarmaydi. */
trait HasSlug
{
    abstract protected function slugSource(): string;

    protected static function bootHasSlug(): void
    {
        static::creating(function (self $model) {
            if (filled($model->slug)) {
                return;
            }

            $base = Str::limit(Str::slug($model->slugSource()), 200, '') ?: Str::lower(Str::random(8));
            $slug = $base;

            for ($n = 2; static::query()->where('slug', $slug)->exists(); $n++) {
                $slug = "{$base}-{$n}";
            }

            $model->slug = $slug;
        });
    }
}
