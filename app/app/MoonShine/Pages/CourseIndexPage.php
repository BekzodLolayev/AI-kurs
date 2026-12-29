<?php

namespace App\MoonShine\Pages;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use App\MoonShine\Panel;
use App\MoonShine\Resources\CategoryResource;
use App\MoonShine\Resources\PanelResource;
use App\MoonShine\Resources\UserResource;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Crud\QueryTags\QueryTag;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Text;

class CourseIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'title', fn (Course $course) => $course->translated('title'))->sortable(),
            Enum::make(__('panel.field.status'), 'status')->attach(CourseStatus::class),
            BelongsTo::make(__('panel.field.category'), 'category', fn (Category $category) => $category->translated('name'), CategoryResource::class),
            Enum::make(__('panel.field.level'), 'level')->attach(CourseLevel::class),
            Text::make(__('panel.field.teacher'), 'teacher_id', fn (Course $course) => $course->teacher->fullName())
                ->canSee(fn (): bool => (bool) Panel::user()?->canReview()),
        ];
    }

    protected function filters(): iterable
    {
        return [
            BelongsTo::make(__('panel.field.category'), 'category', fn (Category $category) => $category->translated('name'), CategoryResource::class)->nullable(),
            Enum::make(__('panel.field.level'), 'level')->attach(CourseLevel::class)->nullable(),
            BelongsTo::make(__('panel.field.teacher'), 'teacher', fn (User $user) => $user->fullName(), UserResource::class)
                ->valuesQuery(fn (Builder $query) => $query->whereHas('courses'))
                ->nullable()
                ->canSee(fn (): bool => (bool) Panel::user()?->canReview()),
        ];
    }

    protected function queryTags(): array
    {
        return [
            QueryTag::make(__('panel.course.all'), fn (Builder $query) => $query)->default(),
            ...array_map(fn (CourseStatus $status) => QueryTag::make(
                $status->toString(),
                fn (Builder $query) => $query->where('status', $status),
            )->alias($status->value), CourseStatus::cases()),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->prepend(
            ActionButton::make('', fn (Course $course): string => route('courses.show', $course))
                ->icon('eye')
                ->square()
                ->blank()
                ->customAttributes(['title' => __('panel.course.preview'), 'aria-label' => __('panel.course.preview')]),
            ...array_map(
                // Tahrirlash sahifasi yopiq bo'lgan o'qituvchi va metodist kurs holatini shu yerdan o'zgartiradi.
                PanelResource::iconOnly(...),
                Panel::user()?->isMethodist()
                    ? $this->getResource()->workflowButtons()
                    : [$this->getResource()->workflowButton('withdraw', 'withdraw', 'arrow-uturn-left')],
            ),
        );
    }
}
