<?php

namespace App\MoonShine\Pages;

use App\MoonShine\Translations;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

class AdvisorFactFormPage extends FormPage
{
    protected function fields(): iterable
    {
        return [
            Translations::tabs(fn (string $suffix, bool $isMain) => [
                Text::make(Translations::label(__('panel.advisor.question'), $suffix), "question{$suffix}")
                    ->placeholder(__('panel.advisor.question_example'))
                    ->required($isMain)
                    ->hint(Translations::hint($isMain)),
                Textarea::make(Translations::label(__('panel.advisor.answer'), $suffix), "answer{$suffix}")
                    ->customAttributes(['rows' => 6, 'maxlength' => 3000])
                    ->required($isMain)
                    ->hint($isMain ? __('panel.advisor.answer_hint') : ''),
            ]),
        ];
    }

    protected function rules(DataWrapperContract $item): array
    {
        return Translations::rules([
            'question' => ['required', 'string', 'max:300'],
            'answer' => ['required', 'string', 'max:3000'],
        ]);
    }
}
