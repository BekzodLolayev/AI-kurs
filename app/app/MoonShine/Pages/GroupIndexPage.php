<?php

namespace App\MoonShine\Pages;

use App\Models\Group;
use App\MoonShine\Resources\PanelResource;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;

class GroupIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'name', fn (Group $group) => $group->translated('name'))->sortable(),
            Text::make(__('panel.field.course'), 'course_id', fn (Group $group) => $group->course->translated('title')),
            Text::make(__('panel.field.curator'), 'curator_id', fn (Group $group) => (string) $group->curator?->fullName()),
            Date::make(__('panel.field.starts_at'), 'starts_at')->format('d.m.Y')->sortable(),
            Number::make(__('panel.field.learners_count'), 'enrollments_count')->sortable(),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->prepend(
            PanelResource::iconOnly($this->getResource()->resultsButton()),
            PanelResource::iconOnly($this->getResource()->addButton()),
        );
    }
}
