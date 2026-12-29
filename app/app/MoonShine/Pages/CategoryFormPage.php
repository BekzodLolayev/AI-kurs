<?php

namespace App\MoonShine\Pages;

use App\Models\Category;
use App\MoonShine\Translations;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

class CategoryFormPage extends FormPage
{
    protected function fields(): iterable
    {
        return [
            Translations::tabs(fn (string $suffix, bool $isMain) => [
                Text::make(Translations::label(__('panel.field.title'), $suffix), "name{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
            ]),
            Select::make(__('panel.field.color'), 'color')
                ->options(collect(Category::COLORS)->mapWithKeys(fn (string $color) => [$color => __("panel.color.{$color}")])->all())
                ->required(),
            Number::make(__('panel.field.position'), 'position')->min(0)->max(1000)->default(0),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            ...Translations::rules(['name' => ['required', 'string', 'max:255']]),
            'name' => ['required', 'string', 'max:255', Rule::unique('categories')->ignore($item->getKey())],
            'color' => ['required', Rule::in(Category::COLORS)],
            'position' => ['required', 'integer', 'between:0,1000'],
        ];
    }
}
