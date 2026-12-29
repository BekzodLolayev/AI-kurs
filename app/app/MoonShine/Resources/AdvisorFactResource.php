<?php

namespace App\MoonShine\Resources;

use App\Models\AdvisorFact;
use App\MoonShine\Pages\AdvisorFactFormPage;
use App\MoonShine\Pages\AdvisorFactIndexPage;

class AdvisorFactResource extends PanelResource
{
    protected string $model = AdvisorFact::class;

    protected string $column = 'question';

    protected bool $createInModal = true;

    protected bool $editInModal = true;

    public function getTitle(): string
    {
        return __('panel.menu.advisor_facts');
    }

    protected function pages(): array
    {
        return [AdvisorFactIndexPage::class, AdvisorFactFormPage::class];
    }

    protected function search(): array
    {
        return AdvisorFact::translatedColumns('question', 'answer');
    }
}
