<?php

namespace App\MoonShine\Pages;

use App\Enums\QuestionType;
use App\Models\Question;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Text;

class QuestionIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.question_text'), 'text', fn (Question $question) => $question->translated('text')),
            Enum::make(__('panel.field.question_type'), 'type')->attach(QuestionType::class),
        ];
    }
}
