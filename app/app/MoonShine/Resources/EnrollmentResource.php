<?php

namespace App\MoonShine\Resources;

use App\Models\Enrollment;
use App\MoonShine\Pages\EnrollmentIndexPage;
use App\MoonShine\Panel;
use Illuminate\Contracts\Database\Eloquent\Builder;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\Action;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\Support\ListOf;
use MoonShine\UI\Components\ActionButton;

/** Faqat ko'rish uchun: yozilish va natijalar saytdagi o'qish jarayonida paydo bo'ladi. */
class EnrollmentResource extends PanelResource
{
    protected string $model = Enrollment::class;

    protected array $with = ['user', 'course', 'group'];

    public function getTitle(): string
    {
        return __('panel.menu.enrollments');
    }

    protected function activeActions(): ListOf
    {
        return new ListOf(Action::class, []);
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        $builder->visibleTo(Panel::user())->withResults();

        return $builder;
    }

    protected function pages(): array
    {
        return [EnrollmentIndexPage::class];
    }

    public function removeButton(): ActionButtonContract
    {
        return ActionButton::make(__('panel.group.remove'))
            ->icon('user-minus')
            ->method('removeFromGroup', resource: $this)
            ->async(HttpMethod::POST)
            ->withConfirm(
                title: __('panel.group.remove'),
                content: __('panel.group.remove_confirm'),
                button: __('panel.group.remove'),
                name: fn (?Enrollment $row) => "group-remove-{$row?->id}",
            )
            ->canSee(fn (?Enrollment $row): bool => $row !== null && Panel::can('removeFromGroup', $row));
    }

    #[AsyncMethod]
    public function removeFromGroup(): JsonResponse
    {
        $row = $this->getItem();
        Panel::authorize('removeFromGroup', $row);
        $group = $row->group_id;
        Enrollment::query()->whereKey($row->getKey())->update(['group_id' => null]);

        return JsonResponse::make()
            ->toast(__('panel.group.removed'), ToastType::SUCCESS)
            ->redirect($this->getIndexPageUrl(['filter' => ['group_id' => $group]]));
    }

    protected function search(): array
    {
        return ['user.name', 'user.surname', 'user.email', 'course.title', 'group.name'];
    }
}
