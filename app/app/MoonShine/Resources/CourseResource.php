<?php

namespace App\MoonShine\Resources;

use App\Models\Course;
use App\MoonShine\Pages\CourseFormPage;
use App\MoonShine\Pages\CourseIndexPage;
use App\MoonShine\Panel;
use Closure;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use MoonShine\Contracts\Core\TypeCasts\DataWrapperContract;
use MoonShine\Contracts\UI\ActionButtonContract;
use MoonShine\Crud\JsonResponse;
use MoonShine\Support\Attributes\AsyncMethod;
use MoonShine\Support\Enums\HttpMethod;
use MoonShine\Support\Enums\ToastType;
use MoonShine\UI\Components\ActionButton;
use MoonShine\UI\Fields\Textarea;

class CourseResource extends PanelResource
{
    protected string $model = Course::class;

    protected string $column = 'title';

    protected array $with = ['category', 'teacher'];

    public function getTitle(): string
    {
        return __('panel.menu.courses');
    }

    protected function pages(): array
    {
        return [CourseIndexPage::class, CourseFormPage::class];
    }

    protected function search(): array
    {
        return Course::translatedColumns('title', 'summary');
    }

    protected function modifyQueryBuilder(Builder $builder): Builder
    {
        $builder->visibleTo(Panel::user());

        return $builder;
    }

    /** Administrator formada boshqa o'qituvchini tanlashi mumkin. */
    protected function beforeCreating(DataWrapperContract $item): DataWrapperContract
    {
        $item->getOriginal()->teacher()->associate(Panel::user());

        return $item;
    }

    /** @return list<ActionButtonContract> */
    public function workflowButtons(): array
    {
        return [
            $this->workflowButton('approve', 'review', 'check')->success(),
            $this->workflowButton('return', 'review', 'arrow-uturn-left', fields: [
                Textarea::make(__('panel.field.note'), 'note')->required()->customAttributes(['maxlength' => 1000, 'rows' => 5]),
            ])->warning(),
            $this->workflowButton('submit', 'submit', 'paper-airplane')->primary(),
            $this->workflowButton('withdraw', 'withdraw', 'arrow-uturn-left'),
            $this->workflowButton('archive', 'archive', 'archive-box'),
            $this->workflowButton('restore', 'restoreFromArchive', 'arrow-uturn-left'),
        ];
    }

    public function workflowButton(string $name, string $ability, string $icon, array $fields = []): ActionButtonContract
    {
        return ActionButton::make(__("panel.course.{$name}"))
            ->icon($icon)
            ->method("{$name}Course", resource: $this)
            ->async(HttpMethod::POST)
            ->withConfirm(
                title: __("panel.course.{$name}"),
                content: __("panel.course.{$name}_confirm"),
                button: __("panel.course.{$name}"),
                fields: $fields,
                name: fn (?Course $course) => "course-{$name}-{$course?->id}",
            )
            ->canSee(fn (?Course $course): bool => $course !== null && Panel::can($ability, $course));
    }

    #[AsyncMethod]
    public function submitCourse(): JsonResponse
    {
        return $this->transition('submit', 'submitted', fn (Course $course) => $course->submitForReview());
    }

    #[AsyncMethod]
    public function withdrawCourse(): JsonResponse
    {
        return $this->transition('withdraw', 'withdrawn', fn (Course $course) => $course->returnToDraft());
    }

    #[AsyncMethod]
    public function approveCourse(): JsonResponse
    {
        return $this->transition('review', 'approved', fn (Course $course) => $course->publish());
    }

    #[AsyncMethod]
    public function returnCourse(Request $request): JsonResponse
    {
        return $this->transition('review', 'returned_done', function (Course $course) use ($request) {
            $data = $request->validate(['note' => ['required', 'string', 'max:1000']]);
            $course->returnToDraft($data['note']);
        });
    }

    #[AsyncMethod]
    public function archiveCourse(): JsonResponse
    {
        return $this->transition('archive', 'archived_done', fn (Course $course) => $course->archive());
    }

    #[AsyncMethod]
    public function restoreCourse(): JsonResponse
    {
        return $this->transition('restoreFromArchive', 'restored', fn (Course $course) => $course->returnToDraft());
    }

    /** @param  Closure(Course): void  $change */
    private function transition(string $ability, string $message, Closure $change): JsonResponse
    {
        $course = $this->getItem();
        Panel::authorize($ability, $course);
        $change($course);

        // Tekshiruvga yuborilgan kurs formasi o'qituvchi uchun yopiladi.
        $url = Panel::can('update', $course) ? $this->getFormPageUrl($course->id) : $this->getIndexPageUrl();

        return JsonResponse::make()->toast(__("panel.course.{$message}"), ToastType::SUCCESS)->redirect($url);
    }
}
