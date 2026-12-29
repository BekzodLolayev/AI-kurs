<?php

namespace App\MoonShine\Pages;

use App\Models\Category;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;

class CategoryIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'name', fn (Category $category) => $category->translated('name')),
            Text::make(__('panel.field.color'), 'color', fn (Category $category) => __("panel.color.{$category->color}")),
            Number::make(__('panel.field.courses_count'), 'courses_count'),
            Number::make(__('panel.field.position'), 'position'),
        ];
    }
}
