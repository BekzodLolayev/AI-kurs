<?php

namespace App\MoonShine\Pages;

use App\Enums\QuestionType;
use App\Models\Answer;
use App\MoonShine\Resources\AnswerResource;
use App\MoonShine\Translations;
use Closure;
use Illuminate\Validation\Rule;
use MoonShine\Laravel\Fields\Relationships\RelationRepeater;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\ID;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

class QuestionFormPage extends ContentFormPage
{
    protected function fields(): iterable
    {
        return [
            Translations::tabs(fn (string $suffix, bool $isMain) => [
                Textarea::make(Translations::label(__('panel.field.question_text'), $suffix), "text{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
            ]),
            Enum::make(__('panel.field.question_type'), 'type')->attach(QuestionType::class)->required(),
            RelationRepeater::make(__('panel.field.answers'), 'answers', resource: AnswerResource::class)
                ->fields([
                    ID::make(),
                    // Variantlar jadvalda, shuning uchun tillar bo'lim emas, ustun.
                    ...array_map(
                        fn (string $suffix, string $code) => Text::make(Translations::label(__('panel.field.answer_text'), "_{$code}"), "text{$suffix}")
                            ->required($suffix === ''),
                        Answer::languageSuffixes(),
                        array_keys(Answer::languageSuffixes()),
                    ),
                    Switcher::make(__('panel.field.is_correct'), 'is_correct'),
                ])
                ->creatable(limit: 10)
                ->removable()
                ->hint(__('panel.field.answers_hint')),
        ];
    }

    protected function contentRules(bool $creating): array
    {
        return [
            ...Translations::rules(['text' => ['required', 'string', 'max:2000']]),
            'type' => ['required', Rule::enum(QuestionType::class)],
            'answers' => ['bail', 'required', 'array', 'min:2', 'max:10', $this->correctAnswers()],
            ...Translations::rules(['answers.*.text' => ['required', 'string', 'max:500']]),
            'answers.*.text' => ['required', 'string', 'max:500', 'distinct:ignore_case'],
            'answers.*.is_correct' => ['nullable', 'boolean'],
        ];
    }

    public function validationMessages(): array
    {
        return [
            'answers.required' => __('panel.error.answers_min'),
            'answers.min' => __('panel.error.answers_min'),
        ];
    }

    private function correctAnswers(): Closure
    {
        return function (string $key, array $answers, Closure $fail) {
            $correct = count(array_filter($answers, fn ($answer) => is_array($answer)
                && filter_var($answer['is_correct'] ?? false, FILTER_VALIDATE_BOOLEAN)));

            $error = match (QuestionType::tryFrom(request()->string('type')->toString())) {
                QuestionType::Multiple => $correct < 2 ? 'answers_many' : null,
                QuestionType::TrueFalse => count($answers) !== 2 ? 'answers_two' : ($correct !== 1 ? 'answers_one' : null),
                QuestionType::Single => $correct !== 1 ? 'answers_one' : null,
                default => null,
            };

            if ($error) {
                $fail(__("panel.error.{$error}"));
            }
        };
    }
}
