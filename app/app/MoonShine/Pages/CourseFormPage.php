<?php

namespace App\MoonShine\Pages;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Course;
use App\Models\User;
use App\MoonShine\Components\CourseBuilder;
use App\MoonShine\Panel;
use App\MoonShine\PictureField;
use App\MoonShine\Resources\CategoryResource;
use App\MoonShine\Resources\UserResource;
use App\MoonShine\Translations;
use App\Support\Picture;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Crud\Components\Fragment;
use MoonShine\Laravel\Fields\Relationships\BelongsTo;
use MoonShine\Laravel\Pages\Crud\FormPage;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Components\Alert;
use MoonShine\UI\Components\Layout\Box;
use MoonShine\UI\Components\Layout\Column;
use MoonShine\UI\Components\Layout\Flex;
use MoonShine\UI\Components\Layout\Grid;
use MoonShine\UI\Components\Layout\LineBreak;
use MoonShine\UI\Components\Modal;
use MoonShine\UI\Fields\Enum;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Textarea;

class CourseFormPage extends FormPage
{
    protected function fields(): iterable
    {
        return [
            Box::make(__('panel.builder.settings'), [
                Translations::tabs(fn (string $suffix, bool $isMain) => [
                    Text::make(Translations::label(__('panel.field.title'), $suffix), "title{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
                    Textarea::make(Translations::label(__('panel.field.summary'), $suffix), "summary{$suffix}")
                        ->hint(__('panel.field.summary_hint'))
                        ->customAttributes(['maxlength' => 300, 'rows' => 2])
                        ->required($isMain),
                    Textarea::make(Translations::label(__('panel.field.description'), $suffix), "description{$suffix}")
                        ->customAttributes(['rows' => 5])
                        ->required($isMain),
                ]),
                PictureField::make(__('panel.field.cover'), 'cover_path', 1280)->hint(__('panel.field.cover_hint')),
                Flex::make([
                    BelongsTo::make(__('panel.field.category'), 'category', fn (Category $category) => $category->translated('name'), CategoryResource::class)
                        ->valuesQuery(fn (Builder $query) => $query->orderBy('position'))
                        ->required(),
                    Enum::make(__('panel.field.level'), 'level')->attach(CourseLevel::class)->required(),
                ]),
                // canSee yetarli emas: yashirin maydon ham so'rovdan qiymat oladi.
                ...(Panel::user()?->isAdmin() ? [
                    BelongsTo::make(__('panel.field.teacher'), 'teacher', fn (User $user) => $user->fullName(), UserResource::class)
                        ->valuesQuery(fn (Builder $query) => $query->whereIn('role', [UserRole::Teacher, UserRole::Admin]))
                        ->default(Panel::user())
                        ->searchable()
                        ->required(),
                ] : []),
                Switcher::make(__('panel.field.sequential'), 'is_sequential')
                    ->hint(__('panel.field.sequential_hint'))
                    ->default(true),
            ]),
        ];
    }

    public function getTitle(): string
    {
        return $this->getResource()->getItem()?->translated('title') ?? parent::getTitle();
    }

    protected function rules(DataWrapperContract $item): array
    {
        return [
            ...Translations::rules([
                'title' => ['required', 'string', 'max:255'],
                'summary' => ['required', 'string', 'max:300'],
                'description' => ['required', 'string', 'max:20000'],
            ]),
            'category_id' => ['required', 'exists:categories,id'],
            'level' => ['required', Rule::enum(CourseLevel::class)],
            'is_sequential' => ['boolean'],
            'cover_path' => Picture::RULES,
            ...(Panel::user()?->isAdmin() ? ['teacher_id' => [
                'required',
                Rule::exists('users', 'id')->whereIn('role', [UserRole::Teacher->value, UserRole::Admin->value]),
            ]] : []),
        ];
    }

    protected function topLayer(): array
    {
        return [...$this->notices(), ...parent::topLayer()];
    }

    /** Mavjud kursda chapda butun tarkib, o'ngda sozlamalar. Yangi kursda faqat sozlamalar. */
    protected function mainLayer(): array
    {
        $course = $this->getResource()->getItem();

        return ! $course?->exists ? parent::mainLayer() : [
            Grid::make([
                Column::make([
                    Fragment::make([CourseBuilder::make($course)])
                        ->name(CourseBuilder::FRAGMENT)
                        ->updateWith(['resourceItem' => $course->id]),
                ])->columnSpan(8),
                Column::make(parent::mainLayer())->columnSpan(4),
            ]),
            // Bo'lakdan tashqarida: tarkib yangilanganda oyna yo'qolib qolmaydi. Manzil har safar tugmadan keladi.
            Modal::make(__('moonshine::ui.edit'), asyncUrl: '#')
                ->name(CourseBuilder::MODAL)
                ->wide()
                ->closeOutside(false)
                ->alwaysLoad()
                ->customAttributes(['data-oyna' => CourseBuilder::MODAL]),
        ];
    }

    protected function buttons(): ListOf
    {
        return new ListOf(ActionButtonContract::class, [
            ...$this->getResource()->workflowButtons(),
            ActionButton::make(__('panel.course.preview'), fn (Course $course): string => route('courses.show', $course))
                ->icon('eye')
                ->blank(),
        ]);
    }

    /** @return list<Alert|LineBreak> */
    private function notices(): array
    {
        $course = $this->getResource()->getItem();

        [$icon, $type, $text] = match (true) {
            ! $course?->exists => ['information-circle', 'info', __('panel.course.save_first')],
            $course->status === CourseStatus::Draft && filled($course->review_note) => ['arrow-uturn-left', 'warning', __('panel.course.returned', ['note' => $course->review_note])],
            $course->status === CourseStatus::Review => ['clock', 'warning', __('panel.course.locked')],
            $course->status === CourseStatus::Published => ['check-circle', 'success', __('panel.course.live')],
            $course->status === CourseStatus::Archived => ['archive-box', 'default', __('panel.course.archived')],
            default => [null, null, null],
        };

        return $text ? [Alert::make($icon, $type)->content(e($text)), LineBreak::make()] : [];
    }
}
