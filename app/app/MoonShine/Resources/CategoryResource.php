<?php

namespace App\MoonShine\Resources;

use App\Models\Category;
use App\MoonShine\Pages\CategoryFormPage;
use App\MoonShine\Pages\CategoryIndexPage;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Support\Enums\SortDirection;

class CategoryResource extends PanelResource
{
    protected string $model = Category::class;

    protected string $column = 'name';

    protected string $sortColumn = 'position';

    protected SortDirection $sortDirection = SortDirection::ASC;

    protected bool $createInModal = true;

    protected bool $editInModal = true;

    public function getTitle(): string
    {
        return __('panel.menu.categories');
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        return $builder->withCount('courses');
    }

    protected function pages(): array
    {
        return [CategoryIndexPage::class, CategoryFormPage::class];
    }

    protected function search(): array
    {
        return Category::translatedColumns('name');
    }
}
