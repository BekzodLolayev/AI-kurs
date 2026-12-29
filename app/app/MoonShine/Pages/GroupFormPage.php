<?php

namespace App\MoonShine\Pages;

use App\Enums\UserRole;
use App\Models\Course;
use App\Models\User;
use App\MoonShine\Resources\CourseResource;
use App\MoonShine\Resources\UserResource;
use App\MoonShine\Translations;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\Alert;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Components\Layout\LineBreak;
use MoonShine\UI\Fields\Date;
use MoonShine\UI\Fields\Text;

class GroupFormPage extends FormPage
{
    /** Kurator bo'la oladigan rollar. */
    private const CURATORS = [UserRole::Curator, UserRole::Teacher, UserRole::Admin];

    protected function fields(): iterable
    {
        return [
            Box::make([
                // Guruhda tinglovchilar bo'lishi mumkin, shuning uchun kurs keyin almashtirilmaydi.
                ...($this->isNew() ? [
                    BelongsTo::make(__('panel.field.course'), 'course', fn (Course $course) => $course->translated('title'), CourseResource::class)->searchable()->nullable()->required(),
                ] : []),
                Translations::tabs(fn (string $suffix, bool $isMain) => [
                    Text::make(Translations::label(__('panel.field.title'), $suffix), "name{$suffix}")
                        ->placeholder(__('panel.group.name_example'))
                        ->required($isMain)
                        ->hint(Translations::hint($isMain)),
                    Text::make(Translations::label(__('panel.field.schedule'), $suffix), "schedule{$suffix}")->placeholder(__('panel.group.schedule_example')),
                ]),
                BelongsTo::make(__('panel.field.curator'), 'curator', fn (User $user) => $user->fullName(), UserResource::class)
                    ->valuesQuery(fn (Builder $query) => $query->whereIn('role', self::CURATORS)->whereNull('blocked_at'))
                    ->searchable()
                    ->nullable(),
                Flex::make([
                    Date::make(__('panel.field.starts_at'), 'starts_at')->required(),
                    Date::make(__('panel.field.ends_at'), 'ends_at')->nullable(),
                ]),
            ]),
        ];
    }

    public function getTitle(): string
    {
        return $this->getResource()->getItem()?->translated('name') ?? parent::getTitle();
    }

    protected function rules(DataWrapperContract $item): array
    {
        $course = $item->getOriginal()->course_id ?? request()->integer('course_id');

        return [
            ...($item->getKey() === null ? ['course_id' => ['required', 'integer', 'exists:courses,id']] : []),
            ...Translations::rules(['name' => ['required', 'string', 'max:255'], 'schedule' => ['nullable', 'string', 'max:255']]),
            'name' => ['required', 'string', 'max:255', Rule::unique('groups')->where('course_id', $course)->ignore($item->getKey())],
            'curator_id' => ['nullable', Rule::exists('users', 'id')->whereIn('role', array_column(self::CURATORS, 'value'))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    protected function topLayer(): array
    {
        return [
            ...($this->isNew() ? [Alert::make('information-circle', 'info')->content(__('panel.group.save_first')), LineBreak::make()] : []),
            ...parent::topLayer(),
        ];
    }

    protected function buttons(): ListOf
    {
        return new ListOf(ActionButtonContract::class, $this->isNew() ? [] : [
            $this->getResource()->addButton()->primary(),
            $this->getResource()->resultsButton(),
        ]);
    }

    private function isNew(): bool
    {
        return $this->getResource()->getItem()?->getKey() === null;
    }
}
