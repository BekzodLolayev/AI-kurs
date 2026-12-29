<?php

namespace App\MoonShine\Pages;

use App\MoonShine\Translations;
use MoonShine\UI\Fields\Text;

class ModuleFormPage extends ContentFormPage
{
    protected function fields(): iterable
    {
        return [Translations::tabs(fn (string $suffix, bool $isMain) => [
            Text::make(Translations::label(__('panel.field.title'), $suffix), "title{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
        ])];
    }

    protected function contentRules(bool $creating): array
    {
        return Translations::rules(['title' => ['required', 'string', 'max:255']]);
    }
}
