<?php

namespace App\MoonShine\Resources;

use App\Models\Course;
use App\Models\Group;
use App\MoonShine\Pages\GroupFormPage;
use App\MoonShine\Pages\GroupIndexPage;
use App\MoonShine\Panel;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Textarea;

class GroupResource extends PanelResource
{
    protected string $model = Group::class;

    protected string $column = 'name';

    protected string $sortColumn = 'starts_at';

    protected array $with = ['course', 'curator'];

    public function getTitle(): string
    {
        return __('panel.menu.groups');
    }

    protected function pages(): array
    {
        return [GroupIndexPage::class, GroupFormPage::class];
    }

    protected function search(): array
    {
        return [
            ...Group::translatedColumns('name'),
            ...array_map(fn (string $column) => "course.{$column}", Course::translatedColumns('title')),
        ];
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        $builder->visibleTo(Panel::user())->withCount('enrollments');

        return $builder;
    }

    public function resultsButton(): ActionButtonContract
    {
        return ActionButton::make(
            __('panel.group.results'),
            fn (Group $group): string => app(EnrollmentResource::class)->getIndexPageUrl(['filter' => ['group_id' => $group->id]]),
        )->icon('chart-bar');
    }

    public function addButton(): ActionButtonContract
    {
        return ActionButton::make(__('panel.group.add'))
            ->icon('user-plus')
            ->method('addLearners', resource: $this)
            ->async(HttpMethod::POST)
            ->withConfirm(
                title: __('panel.group.add'),
                content: __('panel.group.add_confirm'),
                button: __('panel.group.add'),
                fields: [Textarea::make(__('panel.group.emails'), 'emails')->required()->customAttributes(['rows' => 8, 'maxlength' => 20000])],
                name: fn (?Group $group) => "group-add-{$group?->id}",
            )
            ->canSee(fn (?Group $group): bool => $group !== null && $group->exists && Panel::can('update', $group));
    }

    #[AsyncMethod]
    public function addLearners(Request $request): JsonResponse
    {
        $group = $this->getItem();
        Panel::authorize('update', $group);
        $data = $request->validate(['emails' => ['required', 'string', 'max:20000']]);
        $result = $group->addLearners($data['emails']);

        $message = trans_choice('panel.group.added', $result['added']);
        if ($result['unknown']) {
            $message .= ' '.__('panel.group.unknown', ['emails' => implode(', ', array_map(e(...), array_slice($result['unknown'], 0, 10)))]);
        }

        // Topilmagan manzillar bo'lsa, xabar o'qib olinishi uchun sahifa almashmaydi.
        $response = JsonResponse::make()->toast($message, $result['unknown'] ? ToastType::WARNING : ToastType::SUCCESS);

        return $result['unknown'] ? $response : $response->redirect($this->getIndexPageUrl());
    }
}
