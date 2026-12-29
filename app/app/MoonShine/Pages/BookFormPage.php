<?php

namespace App\MoonShine\Pages;

use App\Models\Book;
use App\MoonShine\Translations;
use MoonShine\UI\Fields\File;
use MoonShine\UI\Fields\Text;

class BookFormPage extends ContentFormPage
{
    protected function fields(): iterable
    {
        $title = Translations::tabs(fn (string $suffix, bool $isMain) => [
            Text::make(Translations::label(__('panel.field.title'), $suffix), "title{$suffix}")->required($isMain)->hint(Translations::hint($isMain)),
        ]);

        return ! $this->isCreating() ? [$title, self::replacement(['pdf'])] : [
            $title,
            File::make(__('panel.field.file'), 'path')
                ->disk(Book::DISK)
                ->dir(Book::DIRECTORY)
                ->allowedExtensions(['pdf'])
                ->hint(__('panel.field.book_hint'))
                ->required(),
        ];
    }

    protected function contentRules(bool $creating): array
    {
        return [
            ...Translations::rules(['title' => ['required', 'string', 'max:255']]),
            $creating ? 'path' : self::REPLACEMENT => [$creating ? 'required' : 'nullable', 'file', 'mimes:pdf', 'extensions:pdf', 'max:'.Book::MAX_KILOBYTES],
        ];
    }
}
