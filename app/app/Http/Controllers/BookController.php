<?php

namespace App\Http\Controllers;

use App\Learning\CoursePath;
use App\Models\Book;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookController extends Controller
{
    public function __invoke(Book $book): BinaryFileResponse
    {
        abort_unless(CoursePath::forVisitor($book->course)->canReadBooks(), 403);

        return $book->respond('inline');
    }
}
