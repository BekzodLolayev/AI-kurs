<?php

namespace App\Providers;

use App\MoonShine\Pages\AdvisorSettingsPage;
use App\MoonShine\Resources\AdvisorFactResource;
use App\MoonShine\Resources\AdvisorQuestionResource;
use App\MoonShine\Resources\AnswerResource;
use App\MoonShine\Resources\BookResource;
use App\MoonShine\Resources\CategoryResource;
use App\MoonShine\Resources\CourseResource;
use App\MoonShine\Resources\EnrollmentResource;
use App\MoonShine\Resources\GroupResource;
use App\MoonShine\Resources\LessonFileResource;
use App\MoonShine\Resources\LessonResource;
use App\MoonShine\Resources\ModuleResource;
use App\MoonShine\Resources\QuestionResource;
use App\MoonShine\Resources\QuizResource;
use App\MoonShine\Resources\UserResource;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;

class MoonShineServiceProvider extends ServiceProvider
{
    public function boot(CoreContract $core): void
    {
        $core
            ->resources([
                CourseResource::class,
                BookResource::class,
                ModuleResource::class,
                LessonResource::class,
                LessonFileResource::class,
                QuizResource::class,
                QuestionResource::class,
                AnswerResource::class,
                EnrollmentResource::class,
                GroupResource::class,
                CategoryResource::class,
                UserResource::class,
                AdvisorFactResource::class,
                AdvisorQuestionResource::class,
            ])
            ->pages([...$core->getConfig()->getPages(), AdvisorSettingsPage::class]);
    }
}
