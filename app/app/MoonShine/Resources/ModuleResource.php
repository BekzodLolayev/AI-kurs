<?php

namespace App\MoonShine\Resources;

use App\Models\Module;
use App\MoonShine\Pages\ModuleFormPage;
use App\MoonShine\Pages\ModuleIndexPage;

class ModuleResource extends ContentResource
{
    protected string $model = Module::class;

    protected string $parent = 'course';

    public function getTitle(): string
    {
        return __('panel.field.modules');
    }

    protected function pages(): array
    {
        return [ModuleIndexPage::class, ModuleFormPage::class];
    }
}
