<?php

namespace App\MoonShine\Resources;

use App\Models\LessonFile;
use App\MoonShine\Pages\LessonFileFormPage;
use App\MoonShine\Pages\LessonFileIndexPage;

class LessonFileResource extends ContentResource
{
    protected string $model = LessonFile::class;

    protected string $parent = 'lesson';

    public function getTitle(): string
    {
        return __('panel.field.files');
    }

    protected function pages(): array
    {
        return [LessonFileIndexPage::class, LessonFileFormPage::class];
    }
}
