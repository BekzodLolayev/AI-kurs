<?php

namespace App\MoonShine\Pages;

use App\Models\Quiz;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;

class QuizIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'title', fn (Quiz $quiz) => $quiz->translated('title')),
            Text::make(__('panel.field.questions'), 'id', fn (Quiz $quiz) => $quiz->questions()->count()),
            Number::make(__('panel.field.pass_percent'), 'pass_percent'),
        ];
    }
}
