<?php

namespace App\MoonShine\Pages;

use App\Models\AdvisorFact;
use Illuminate\Support\Str;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Text;

class AdvisorFactIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.advisor.question'), 'question', fn (AdvisorFact $fact) => $fact->translated('question')),
            Text::make(__('panel.advisor.answer'), 'answer', fn (AdvisorFact $fact) => Str::limit($fact->translated('answer'), 160)),
        ];
    }
}
