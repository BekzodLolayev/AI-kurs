<?php

namespace App\MoonShine\Resources;

use App\Models\Quiz;
use App\MoonShine\Pages\QuizFormPage;
use App\MoonShine\Pages\QuizIndexPage;

class QuizResource extends ContentResource
{
    protected string $model = Quiz::class;

    protected string $parent = 'module';

    public function getTitle(): string
    {
        return __('panel.field.quizzes');
    }

    protected function pages(): array
    {
        return [QuizIndexPage::class, QuizFormPage::class];
    }
}
