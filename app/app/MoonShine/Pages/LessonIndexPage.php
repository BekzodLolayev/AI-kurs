<?php

namespace App\MoonShine\Pages;

use App\Models\Lesson;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;

class LessonIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'title', fn (Lesson $lesson) => $lesson->translated('title')),
            Number::make(__('panel.field.duration'), 'duration_minutes'),
            Switcher::make(__('panel.field.is_preview'), 'is_preview'),
        ];
    }
}
