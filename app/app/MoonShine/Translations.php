<?php

namespace App\MoonShine;

use App\Models\Course;
use Closure;
use Illuminate\Support\Str;
use MoonShine\Contracts\UI\ComponentContract;
use MoonShine\UI\Components\Tabs;
use MoonShine\UI\Components\Tabs\Tab;

/** Formalardagi til bo'limlari: o'zbekchasi majburiy, qolganlari ixtiyoriy. */
final class Translations
{
    /**
     * @param  Closure(string $suffix, bool $isMain): list<ComponentContract>  $fields  $suffix ustun nomiga qo'shiladi: "", "_ru", "_en"
     */
    public static function tabs(Closure $fields): Tabs
    {
        $names = config('moonshine.locales');

        return Tabs::make(collect(Course::languageSuffixes())
            ->map(fn (string $suffix, string $code) => Tab::make($names[$code], $fields($suffix, $suffix === '')))
            ->values()
            ->all());
    }

    /**
     * Asosiy til qoidalarini boshqa tillarga ko'chiradi, faqat ular bo'sh qolishi mumkin.
     *
     * @param  array<string, list<mixed>>  $rules
     * @return array<string, list<mixed>>
     */
    public static function rules(array $rules): array
    {
        $all = [];

        foreach ($rules as $column => $list) {
            foreach (Course::languageSuffixes() as $suffix) {
                $all[$column.$suffix] = $suffix === ''
                    ? $list
                    : ['nullable', ...array_values(array_filter($list, fn (mixed $rule) => ! in_array($rule, ['required', 'nullable'], true)))];
            }
        }

        return $all;
    }

    /** Xato xabarida qaysi til haqida gap ketayotgani ko'rinsin: "Nomi (RU)". */
    public static function label(string $label, string $suffix): string
    {
        return $suffix === '' ? $label : $label.' ('.Str::upper(ltrim($suffix, '_')).')';
    }

    /** Tarjima bo'limidagi birinchi maydon ostidagi izoh. */
    public static function hint(bool $isMain): string
    {
        return $isMain ? '' : __('panel.field.translation_hint');
    }
}
