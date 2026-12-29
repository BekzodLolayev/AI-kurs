<?php

namespace App\MoonShine\Resources;

use App\Models\Answer;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/** Alohida sahifasi yo'q: javoblar faqat savol formasi ichida tahrirlanadi. */
class AnswerResource extends PanelResource
{
    protected string $model = Answer::class;

    protected string $column = 'text';

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, []);
    }

    protected function pages(): array
    {
        return [];
    }
}
