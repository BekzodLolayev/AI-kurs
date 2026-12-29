<?php

namespace App\MoonShine\Resources;

use App\Models\Lesson;
use App\MoonShine\Pages\LessonFormPage;
use App\MoonShine\Pages\LessonIndexPage;
use App\MoonShine\Panel;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use MoonShine\Support\Attributes\AsyncMethod;

class LessonResource extends ContentResource
{
    protected string $model = Lesson::class;

    protected string $parent = 'module';

    public function getTitle(): string
    {
        return __('panel.field.lessons');
    }

    /** Darsdan YouTube videosini yoki matnni hamma tilda olib tashlaydi. */
    #[AsyncMethod]
    public function clear(Request $request): void
    {
        $lesson = $this->getItemOrFail();
        Panel::authorize('update', $lesson);

        $column = match ($request->string('qism')->toString()) {
            'youtube' => 'video_url',
            'matn' => 'body',
            default => throw ValidationException::withMessages(['qism' => __('panel.error.forbidden')]),
        };
        $lesson->update(array_fill_keys(Lesson::translatedColumns($column), null));

        session()->flash('toast', ['type' => 'success', 'message' => __('moonshine::ui.deleted')]);
    }

    protected function pages(): array
    {
        return [LessonIndexPage::class, LessonFormPage::class];
    }
}
