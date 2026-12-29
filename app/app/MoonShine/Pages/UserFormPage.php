<?php

namespace App\MoonShine\Pages;

use App\Enums\UserRole;
use App\MoonShine\Panel;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Fields\Email;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Password;
use MoonShine\UI\Fields\PasswordRepeat;
use MoonShine\UI\Fields\Text;

class UserFormPage extends FormPage
{
    protected function fields(): iterable
    {
        $user = $this->getResource()->getItem();
        $isNew = ! $user?->exists;

        return [
            Box::make([
                Flex::make([
                    Text::make(__('panel.field.name'), 'name')->required(),
                    Text::make(__('panel.field.surname'), 'surname'),
                ]),
                Email::make(__('panel.field.email'), 'email')->required(),
                // Administrator o'z rolini o'zgartira olmaydi, shuning uchun maydon formaga qo'shilmaydi.
                ...($isNew || Panel::can('restrict', $user)
                    ? [Enum::make(__('panel.field.role'), 'role')->attach(UserRole::class)->default(UserRole::Learner)->required()]
                    : []),
            ]),
            Box::make(__('panel.tab.password'), [
                Flex::make([
                    Password::make(__('panel.field.password'), 'password')
                        ->customAttributes(['autocomplete' => 'new-password'])
                        ->hint($isNew ? '' : __('panel.user.password_hint'))
                        ->eye(),
                    PasswordRepeat::make(__('panel.field.password_repeat'), 'password_confirmation')
                        ->customAttributes(['autocomplete' => 'new-password'])
                        ->eye(),
                ]),
            ]),
        ];
    }

    public function prepareForValidation(): void
    {
        request()->merge([
            'email' => Str::lower(trim(request()->string('email')->toString())),
            'surname' => request()->string('surname')->trim()->toString(),
        ]);
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'surname' => ['nullable', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($item->getKey())],
            'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
            'password' => [$item->getKey() === null ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
        ];
    }
}
