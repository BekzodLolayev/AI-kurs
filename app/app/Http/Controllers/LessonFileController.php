<?php

namespace App\Http\Controllers;

use App\Models\LessonFile;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LessonFileController extends Controller
{
    public function __invoke(LessonFile $file): BinaryFileResponse
    {
        Gate::authorize('view', $file);

        return $file->respond();
    }
}
