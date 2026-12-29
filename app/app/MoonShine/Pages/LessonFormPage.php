<?php

namespace App\MoonShine\Pages;

use App\Models\Lesson;
use App\MoonShine\Translations;
use Illuminate\Http\UploadedFile;
use MoonShine\EasyMde\Fields\Markdown;
use MoonShine\UI\Fields\Number;
use MoonShine\UI\Fields\Switcher;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Url;

class LessonFormPage extends ContentFormPage
{
    /** Yangi dars bilan birga yuklanadigan fayl. Darsda bunday ustun yo'q, fayl LessonFile bo'lib saqlanadi. */
    private const FILE = 'fayl';

    public function validationMessages(): array
    {
        return collect(Lesson::languageSuffixes())
            ->mapWithKeys(fn (string $suffix) => [
                "video_url{$suffix}.regex" => Translations::label(__('panel.field.video_url'), $suffix).': '.__('panel.error.youtube'),
            ])
            ->all();
    }

    /** Oynada faqat so'ralgan qism chiqadi: video darsda fayl, matnli darsda matn. */
    private function has(string $field): bool
    {
        $creating = $this->isCreating();

        return in_array($field, match (self::part()) {
            'sozlama' => ['title', 'settings'],
            'video', 'pdf' => ['title', 'settings', ...($creating ? [self::FILE] : [])],
            'youtube' => $creating ? ['title', 'video_url', 'settings'] : ['video_url'],
            'matn' => $creating ? ['title', 'body', 'settings'] : ['body'],
            default => ['title', 'video_url', 'body', 'settings'],
        }, true);
    }

    protected function fields(): iterable
    {
        return [
            ...($this->has(self::FILE) ? [
                LessonFileFormPage::fileField(self::FILE, self::part())
                    ->onApply(fn (Lesson $lesson) => $lesson)
                    ->onAfterApply(fn (Lesson $lesson, mixed $file) => $file instanceof UploadedFile ? $lesson->attach($file) : $lesson),
            ] : []),
            Translations::tabs(fn (string $suffix, bool $isMain) => [
                ...($this->has('title') ? [
                    Text::make(Translations::label(__('panel.field.title'), $suffix), "title{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
                ] : []),
                ...($this->has('video_url') ? [
                    Url::make(Translations::label(__('panel.field.video_url'), $suffix), "video_url{$suffix}")->hint(__('panel.field.video_hint'))->nullable(),
                ] : []),
                ...($this->has('body') ? [
                    Markdown::make(Translations::label(__('panel.field.body'), $suffix), "body{$suffix}")
                        ->toolbar(['bold', 'italic', 'heading', '|', 'unordered-list', 'ordered-list', 'quote', 'code', '|', 'link', 'table', '|', 'preview', 'undo', 'redo'])
                        ->addOption('spellChecker', false),
                ] : []),
            ]),
            ...($this->has('settings') ? [
                Number::make(__('panel.field.duration'), 'duration_minutes')->min(0)->max(600)->default(0),
                Switcher::make(__('panel.field.is_preview'), 'is_preview')->hint(__('panel.field.is_preview_hint')),
            ] : []),
        ];
    }

    protected function contentRules(bool $creating): array
    {
        return [
            ...($this->has(self::FILE) ? [self::FILE => LessonFileFormPage::fileRules(self::FILE, self::part())] : []),
            ...Translations::rules(array_filter([
                'title' => ['required', 'string', 'max:255'],
                'video_url' => [$creating && self::part() === 'youtube' ? 'required' : 'nullable', 'string', 'max:255', 'regex:'.Lesson::YOUTUBE],
                'body' => ['nullable', 'string', 'max:100000'],
            ], $this->has(...), ARRAY_FILTER_USE_KEY)),
            ...($this->has('settings') ? [
                'duration_minutes' => ['required', 'integer', 'between:0,600'],
                'is_preview' => ['boolean'],
            ] : []),
        ];
    }
}
