<?php

namespace App\MoonShine\Pages;

use App\Models\LessonFile;
use App\MoonShine\Translations;
use MoonShine\UI\Fields\File;
use MoonShine\UI\Fields\Text;

class LessonFileFormPage extends ContentFormPage
{
    /** @param string $kind LessonFile::KINDS kaliti, bo'sh bo'lsa hamma turdagi fayl. */
    public static function fileField(string $column, string $kind): File
    {
        return File::make(__(match ($kind) {
            'video' => 'panel.builder.video',
            'pdf' => 'panel.builder.pdf',
            default => 'panel.field.file',
        }), $column)
            ->disk(LessonFile::DISK)
            ->dir(LessonFile::DIRECTORY)
            ->allowedExtensions(LessonFile::extensions($kind))
            ->hint(__(match ($kind) {
                'video' => 'panel.builder.video_hint',
                'pdf' => 'panel.builder.pdf_hint',
                default => 'panel.field.file_hint',
            }))
            ->required();
    }

    /** @return list<string> */
    public static function fileRules(string $column, string $kind): array
    {
        $extensions = implode(',', LessonFile::extensions($kind));
        $isVideo = in_array(strtolower((string) request()->file($column)?->getClientOriginalExtension()), LessonFile::VIDEOS, true);

        return [
            'required', 'file', "mimes:{$extensions}", "extensions:{$extensions}",
            'max:'.($isVideo ? LessonFile::MAX_VIDEO_KILOBYTES : LessonFile::MAX_KILOBYTES),
        ];
    }

    protected function fields(): iterable
    {
        return [
            $this->isCreating()
                ? self::fileField('path', self::part())
                : self::replacement(LessonFile::extensions($this->kind()), isVideo: $this->kind() === 'video'),
            Translations::tabs(fn (string $suffix, bool $isMain) => [
                Text::make(Translations::label(__('panel.field.title'), $suffix), "title{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
            ]),
        ];
    }

    protected function contentRules(bool $creating): array
    {
        return [
            ...Translations::rules(['title' => ['required', 'string', 'max:255']]),
            ...($creating
                ? ['path' => self::fileRules('path', self::part())]
                : [self::REPLACEMENT => ['nullable', ...array_slice(self::fileRules(self::REPLACEMENT, $this->kind()), 1)]]),
        ];
    }

    /** Videoning o'rniga video, PDF o'rniga PDF qo'yiladi, qolganlariga istalgan fayl. */
    private function kind(): string
    {
        $file = $this->getResource()->getItem();

        return match (true) {
            $file?->isVideo() => 'video',
            $file?->isPdf() => 'pdf',
            default => '',
        };
    }
}
