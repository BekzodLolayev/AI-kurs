<?php

namespace App\MoonShine\Resources;

use App\Models\Book;
use App\MoonShine\Pages\BookFormPage;
use App\MoonShine\Pages\BookIndexPage;

class BookResource extends ContentResource
{
    protected string $model = Book::class;

    protected string $parent = 'course';

    public function getTitle(): string
    {
        return __('panel.field.books');
    }

    protected function pages(): array
    {
        return [BookIndexPage::class, BookFormPage::class];
    }
}
