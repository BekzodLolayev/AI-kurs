<?php

namespace App\MoonShine\Layouts;

use App\Models\AdvisorSettings;
use App\Models\Category;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\User;
use App\MoonShine\Pages\AdvisorSettingsPage;
use App\MoonShine\Panel;
use App\MoonShine\Resources\AdvisorFactResource;
use App\MoonShine\Resources\AdvisorQuestionResource;
use App\MoonShine\Resources\CategoryResource;
use App\MoonShine\Resources\CourseResource;
use App\MoonShine\Resources\EnrollmentResource;
use App\MoonShine\Resources\GroupResource;
use App\MoonShine\Resources\UserResource;
use MoonShine\AssetManager\InlineJs;
use MoonShine\Laravel\Layouts\AppLayout;
use MoonShine\MenuManager\MenuGroup;
use MoonShine\MenuManager\MenuItem;

final class PanelLayout extends AppLayout
{
    /** Sukut bo'yicha xabar 2 soniyada yo'qoladi, xato matnini o'qib ulgurib bo'lmaydi. */
    protected function assets(): array
    {
        return [
            ...parent::assets(),
            InlineJs::make("document.addEventListener('DOMContentLoaded', () => window.MoonShine?.config().setToastDuration(7000))"),
        ];
    }

    protected function menu(): array
    {
        $can = fn (string $model) => fn (): bool => (bool) Panel::user()?->can('viewAny', $model);

        return [
            MenuItem::make(CourseResource::class, __('panel.menu.courses'), 'academic-cap')->canSee($can(Course::class)),
            MenuItem::make(GroupResource::class, __('panel.menu.groups'), 'user-group')->canSee($can(Group::class)),
            MenuItem::make(EnrollmentResource::class, __('panel.menu.enrollments'), 'chart-bar')->canSee($can(Enrollment::class)),
            MenuItem::make(CategoryResource::class, __('panel.menu.categories'), 'tag')->canSee($can(Category::class)),
            MenuItem::make(UserResource::class, __('panel.menu.users'), 'users')->canSee($can(User::class)),
            MenuGroup::make(__('panel.menu.advisor'), [
                MenuItem::make(AdvisorSettingsPage::class, __('panel.menu.advisor_settings'), 'cog-6-tooth'),
                MenuItem::make(AdvisorFactResource::class, __('panel.menu.advisor_facts'), 'book-open'),
                MenuItem::make(AdvisorQuestionResource::class, __('panel.menu.advisor_questions'), 'inbox'),
            ], 'chat-bubble-left-right')->canSee($can(AdvisorSettings::class)),
            MenuItem::make(fn (): string => route('home'), __('panel.menu.site'), 'arrow-top-right-on-square')->blank(),
        ];
    }

    protected function getFooterMenu(): array
    {
        return [];
    }

    protected function getFooterCopyright(): string
    {
        return '&copy; '.now()->year.' '.e(config('app.name'));
    }
}
