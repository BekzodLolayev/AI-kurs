<?php

namespace App\MoonShine\Pages;

use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\User;
use App\MoonShine\Panel;
use App\MoonShine\Resources\CourseResource;
use App\MoonShine\Resources\EnrollmentResource;
use MoonShine\Laravel\Pages\Page;
use MoonShine\MenuManager\Attributes\SkipMenu;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Alert;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Layout\LineBreak;
use MoonShine\UI\Components\Metrics\Wrapped\ValueMetric;

#[SkipMenu]
class Dashboard extends Page
{
    public function getBreadcrumbs(): array
    {
        return ['#' => $this->getTitle()];
    }

    public function getTitle(): string
    {
        return __('panel.dashboard.title');
    }

    protected function components(): iterable
    {
        $user = Panel::user();
        $courses = fn (CourseStatus $status) => Course::query()->visibleTo($user)->where('status', $status);
        $enrollments = fn () => Enrollment::query()->visibleTo($user);

        $metrics = array_map(fn (string $name) => match ($name) {
            'users' => $this->metric($name, User::query()->count(), 'users'),
            'drafts' => $this->metric($name, $courses(CourseStatus::Draft)->count(), 'pencil-square'),
            'review' => $this->metric($name, $courses(CourseStatus::Review)->count(), 'clock'),
            'published' => $this->metric($name, $courses(CourseStatus::Published)->count(), 'academic-cap'),
            'archived' => $this->metric($name, $courses(CourseStatus::Archived)->count(), 'archive-box'),
            'groups' => $this->metric($name, Group::query()->visibleTo($user)->count(), 'user-group'),
            'enrollments' => $this->metric($name, $enrollments()->count(), 'user-plus'),
            'lagging' => $this->metric($name, $enrollments()->lagging()->count(), 'bell-alert'),
            'completed' => $this->metric($name, $enrollments()->whereNotNull('completed_at')->count(), 'check-badge'),
        }, match ($user->role) {
            UserRole::Curator => ['groups', 'enrollments', 'lagging', 'completed'],
            UserRole::Methodist => ['review', 'published', 'drafts', 'archived'],
            UserRole::Teacher => ['drafts', 'published', 'enrollments', 'completed'],
            default => ['users', 'published', 'enrollments', 'completed'],
        });

        if ($user->isCurator()) {
            return [
                Grid::make($metrics),
                LineBreak::make(),
                ActionButton::make(__('panel.dashboard.results'), app(EnrollmentResource::class)->getIndexPageUrl())->primary()->icon('chart-bar'),
            ];
        }

        $waiting = $courses(CourseStatus::Review)->count();
        $returned = ! $user->isTeacher() ? 0 : $courses(CourseStatus::Draft)->whereNotNull('review_note')->count();

        return [
            Grid::make($metrics),
            LineBreak::make(),
            Alert::make('clock', $waiting ? 'warning' : 'default')
                ->content(trans_choice('panel.dashboard.waiting', $waiting)),
            ...($returned ? [Alert::make('arrow-uturn-left', 'error')
                ->content(__('panel.dashboard.returned', ['count' => $returned]))] : []),
            LineBreak::make(),
            ActionButton::make(__('panel.dashboard.open'), app(CourseResource::class)->getIndexPageUrl())->primary()->icon('academic-cap'),
        ];
    }

    private function metric(string $name, int $value, string $icon): Column
    {
        return Column::make([
            ValueMetric::make(__("panel.dashboard.{$name}"))->value($value)->icon($icon),
        ], colSpan: 3, adaptiveColSpan: 6);
    }
}
