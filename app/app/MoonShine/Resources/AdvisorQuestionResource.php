<?php

namespace App\MoonShine\Resources;

use App\Models\AdvisorQuestion;
use App\MoonShine\Pages\AdvisorQuestionIndexPage;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\ListOf;

/** Faqat ko'rish va o'chirish uchun: savollar saytdagi suhbatda paydo bo'ladi. */
class AdvisorQuestionResource extends PanelResource
{
    protected string $model = AdvisorQuestion::class;

    protected array $with = ['user'];

    public function getTitle(): string
    {
        return __('panel.menu.advisor_questions');
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, [Action::DELETE]);
    }

    protected function pages(): array
    {
        return [AdvisorQuestionIndexPage::class];
    }

    protected function search(): array
    {
        return ['question', 'answer'];
    }
}
