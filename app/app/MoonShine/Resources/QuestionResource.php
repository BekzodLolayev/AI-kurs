<?php

namespace App\MoonShine\Resources;

use App\Models\Question;
use App\MoonShine\Pages\QuestionFormPage;
use App\MoonShine\Pages\QuestionIndexPage;

class QuestionResource extends ContentResource
{
    protected string $model = Question::class;

    protected string $parent = 'quiz';

    protected string $column = 'text';

    public function getTitle(): string
    {
        return __('panel.field.questions');
    }

    protected function pages(): array
    {
        return [QuestionIndexPage::class, QuestionFormPage::class];
    }
}
