<?php

namespace App\MoonShine\Pages;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Crud\QueryTags\QueryTag;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\Support\Enums\Color;
use MoonShine\Support\ListOf;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Text;

class UserIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.name'), 'name', fn (User $user) => $user->fullName())->sortable(),
            Text::make(__('panel.field.email'), 'email')->sortable(),
            Enum::make(__('panel.field.role'), 'role')->attach(UserRole::class),
            Text::make(__('panel.field.state'), 'blocked_at', fn (User $user) => __($user->isBlocked() ? 'panel.user.blocked' : 'panel.user.active'))
                ->badge(fn (mixed $value) => $value === null || $value === __('panel.user.active') ? Color::GREEN : Color::RED),
            Date::make(__('panel.field.created_at'), 'created_at')->format('d.m.Y')->sortable(),
        ];
    }

    protected function filters(): iterable
    {
        return [Enum::make(__('panel.field.role'), 'role')->attach(UserRole::class)->nullable()];
    }

    protected function queryTags(): array
    {
        return [
            QueryTag::make(__('panel.course.all'), fn (Builder $query) => $query)->default(),
            ...array_map(fn (UserRole $role) => QueryTag::make(
                $role->toString(),
                fn (Builder $query) => $query->where('role', $role),
            )->alias($role->value), UserRole::cases()),
            QueryTag::make(__('panel.user.blocked'), fn (Builder $query) => $query->whereNotNull('blocked_at'))->alias('blocked'),
        ];
    }

    protected function buttons(): ListOf
    {
        return parent::buttons()->add(...$this->getResource()->blockButtons());
    }
}
