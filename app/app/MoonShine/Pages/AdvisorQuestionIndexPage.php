<?php

namespace App\MoonShine\Pages;

use App\Enums\AdvisorOutcome;
use App\Models\AdvisorQuestion;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Crud\QueryTags\QueryTag;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Text;

class AdvisorQuestionIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Date::make(__('panel.advisor.asked_at'), 'created_at')->format('d.m.Y H:i')->sortable(),
            Text::make(__('panel.advisor.person'), 'user_id', fn (AdvisorQuestion $row) => $row->user?->fullName() ?? __('panel.advisor.guest')),
            Enum::make(__('panel.field.state'), 'outcome')->attach(AdvisorOutcome::class),
            Text::make(__('panel.advisor.question'), 'question')->withoutTextWrap(),
            // Admin javobni baholaydi, shuning uchun matn qisqartirilmaydi.
            Text::make(__('panel.advisor.answer'), 'answer', fn (AdvisorQuestion $row) => $row->answer ?? (string) $row->error)->withoutTextWrap(),
            Text::make(__('panel.advisor.cost'), 'cost', fn (AdvisorQuestion $row) => '$'.number_format($row->cost / 1_000_000, 4)),
        ];
    }

    protected function queryTags(): array
    {
        return [
            QueryTag::make(__('panel.course.all'), fn (Builder $query) => $query)->default(),
            ...array_map(fn (AdvisorOutcome $outcome) => QueryTag::make(
                $outcome->toString(),
                fn (Builder $query) => $query->where('outcome', $outcome),
            )->alias($outcome->value), [AdvisorOutcome::Unknown, AdvisorOutcome::Answered, AdvisorOutcome::OffTopic, AdvisorOutcome::Failed]),
        ];
    }
}
