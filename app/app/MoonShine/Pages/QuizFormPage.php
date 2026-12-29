<?php

namespace App\MoonShine\Pages;

use App\MoonShine\Translations;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Text;

class QuizFormPage extends ContentFormPage
{
    protected function fields(): iterable
    {
        return [
            Translations::tabs(fn (string $suffix, bool $isMain) => [
                Text::make(Translations::label(__('panel.field.title'), $suffix), "title{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
            ]),
            Flex::make([
                Number::make(__('panel.field.pass_percent'), 'pass_percent')->min(1)->max(100)->default(70)->required(),
                Number::make(__('panel.field.max_attempts'), 'max_attempts')->min(1)->max(100)->default(3)->required(),
                Number::make(__('panel.field.time_limit'), 'time_limit_minutes')->min(1)->max(600)->nullable()
                    ->hint(__('panel.field.time_limit_hint')),
            ]),
        ];
    }

    protected function contentRules(bool $creating): array
    {
        return [
            ...Translations::rules(['title' => ['required', 'string', 'max:255']]),
            'pass_percent' => ['required', 'integer', 'between:1,100'],
            'max_attempts' => ['required', 'integer', 'between:1,100'],
            'time_limit_minutes' => ['nullable', 'integer', 'between:1,600'],
        ];
    }
}
