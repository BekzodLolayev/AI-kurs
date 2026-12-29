<?php

namespace App\Providers;

use App\Models\AdvisorFact;
use App\Models\AdvisorQuestion;
use App\Models\AdvisorSettings;
use App\Models\Book;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Module;
use App\Models\Question;
use App\Models\Quiz;
use App\Policies\AdvisorPolicy;
use App\Policies\CourseContentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Module::class, Lesson::class, LessonFile::class, Quiz::class, Question::class, Book::class] as $model) {
            Gate::policy($model, CourseContentPolicy::class);
        }
        foreach ([AdvisorSettings::class, AdvisorFact::class, AdvisorQuestion::class] as $model) {
            Gate::policy($model, AdvisorPolicy::class);
        }
    }
}
