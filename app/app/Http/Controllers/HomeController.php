<?php

namespace App\Http\Controllers;

use App\Http\Resources\CourseCardResource;
use App\Models\Course;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('Home', [
            'courses' => CourseCardResource::collection(
                Course::published()->forCard()->latest('published_at')->latest('id')->limit(3)->get(),
            )->resolve(),
            'categories' => CourseController::categories(),
        ]);
    }
}
