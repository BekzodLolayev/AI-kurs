<?php

namespace App\MoonShine\Pages;

use App\Models\Module;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Text;

class ModuleIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'title', fn (Module $module) => $module->translated('title')),
            Text::make(__('panel.field.lessons'), 'id', fn (Module $module) => $module->lessons()->count()),
            Text::make(__('panel.field.quizzes'), 'position', fn (Module $module) => $module->quizzes()->count()),
        ];
    }
}
