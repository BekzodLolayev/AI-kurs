<?php

namespace App\MoonShine\Pages;

use App\Models\Book;
use MoonShine\Laravel\Pages\Crud\IndexPage;
use MoonShine\UI\Fields\Text;
use MoonShine\UI\Fields\Url;

class BookIndexPage extends IndexPage
{
    protected function fields(): iterable
    {
        return [
            Text::make(__('panel.field.title'), 'title', fn (Book $book) => $book->translated('title')),
            Url::make(__('panel.field.file'), 'path', fn (Book $book) => route('books.show', $book))
                ->title(fn () => __('panel.open_file'))
                ->blank(),
        ];
    }
}
