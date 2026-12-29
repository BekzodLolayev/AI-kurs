<?php

namespace App\MoonShine\Pages;

use App\Models\LessonFile;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Url;

class LessonFileIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'title', fn (LessonFile $lessonFile) => $lessonFile->translated('title')),
            Url::make(__('panel.field.file'), 'path', fn (LessonFile $file) => route('panel.lesson-files.show', $file))
                ->title(fn () => __('panel.download')),
        ];
    }
}
