<?php

namespace App\MoonShine\Pages;

use App\Models\Enrollment;
use App\Models\Group;
use App\MoonShine\Panel;
use App\MoonShine\Resources\PanelResource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Crud\QueryTags\QueryTag;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Select;
use MoonShine\UI\Fields\Text;

class EnrollmentIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.learner'), 'user_id', fn (Enrollment $row) => $row->user->fullName()),
            Text::make(__('panel.field.email'), 'email', fn (Enrollment $row) => $row->user->email)
                ->canSee(fn (): bool => (bool) Panel::user()?->isAdmin() || (bool) Panel::user()?->isCurator()),
            Text::make(__('panel.field.course'), 'course_id', fn (Enrollment $row) => $row->course->translated('title')),
            Text::make(__('panel.field.group'), 'group_id', fn (Enrollment $row) => (string) $row->group?->translated('name')),
            Text::make(__('panel.field.progress'), 'lessons_done', fn (Enrollment $row) => "{$row->progressPercent()}% ({$row->lessons_done}/{$row->lessons_total})"),
            Text::make(__('panel.field.quiz_score'), 'quiz_score', fn (Enrollment $row) => $row->quiz_score === null ? '' : ((int) $row->quiz_score).'%'),
            Date::make(__('panel.field.last_activity'), 'last_activity_at')->format('d.m.Y H:i')->sortable(),
            Date::make(__('panel.field.completed_at'), 'completed_at')->format('d.m.Y')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [
            Select::make(__('panel.field.group'), 'group_id')
                ->options(fn (): array => Group::query()->visibleTo(Panel::user())->with('course')->latest('starts_at')->get()
                    ->mapWithKeys(fn (Group $group) => [$group->id => "{$group->translated('name')} ({$group->course->translated('title')})"])->all())
                ->searchable()
                ->nullable(),
        ];
    }

    protected function queryTags(): array
    {
        return [
            QueryTag::make(__('panel.course.all'), fn (Builder $query) => $query)->default(),
            QueryTag::make(__('panel.enrollment.lagging', ['days' => Enrollment::LAGGING_DAYS]), fn (Builder $query) => $query->lagging())->alias('lagging'),
            QueryTag::make(__('panel.enrollment.completed'), fn (Builder $query) => $query->whereNotNull('completed_at'))->alias('completed'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(PanelResource::iconOnly($this->getResource()->removeButton()));
    }
}
