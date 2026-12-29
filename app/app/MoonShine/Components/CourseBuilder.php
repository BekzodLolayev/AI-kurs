<?php

namespace App\MoonShine\Components;

use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\MoonShine\Resources\ContentResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use MoonShine\AssetManager\Css;
use MoonShine\AssetManager\Js;
use MoonShine\EasyMde\Fields\Markdown;
use MoonShine\UI\Components\MoonShineComponent;

/**
 * Kursning butun tarkibi bitta sahifada: modullar, ular ichida darslar va testlar,
 * dars ichida video, matn va fayllar. Formalar CourseFormPage'dagi bitta oynada ochiladi.
 */
class CourseBuilder extends MoonShineComponent
{
    /** Tarkibni yangilaydigan bo'lak nomi. */
    public const FRAGMENT = 'kurs-tarkibi';

    /** Formalar ochiladigan oyna nomi. */
    public const MODAL = 'kurs-oynasi';

    protected string $view = 'panel.course-builder';

    public function __construct(private readonly Course $course)
    {
        parent::__construct();

        // Matn muharriri keyin oynada ochiladi, uning fayllari esa sahifa bilan birga yuklanishi kerak.
        Markdown::make('', 'body');
    }

    protected function assets(): array
    {
        $version = fn (string $file) => $file.'?v='.filemtime(public_path($file));

        return [
            Css::make($version('panel/course-builder.css')),
            Js::make($version('panel/course-builder.js')),
        ];
    }

    protected function viewData(): array
    {
        return [
            'course' => $this->course->load(['books', 'modules.lessons.files', 'modules.quizzes.questions.answers']),
            'form' => self::formUrl(...),
            'delete' => fn (string $resource, Model $item): string => app($resource)->getRoute('crud.destroy', $item->getKey()),
            'method' => fn (string $resource, string $method, ?Model $item = null, array $params = []): string => app($resource)->methodUrl($method, $item, $params),
            'size' => self::size(...),
            'excerpt' => fn (Lesson $lesson): string => Str::limit(trim(strip_tags(Str::markdown((string) $lesson->translated('body'), ['html_input' => 'strip']))), 220),
        ];
    }

    /**
     * Oynada ochiladigan forma: saqlangach sahifa almashmaydi, faqat tarkib yangilanadi (ContentFormPage).
     *
     * @param  class-string<ContentResource>  $resource
     * @param  array<string, mixed>  $params
     */
    private static function formUrl(string $resource, ?Model $item = null, array $params = []): string
    {
        return app($resource)->getFormPageUrl($item?->getKey(), [...$params, 'oyna' => 1, '_async_form' => 1], fragment: 'crud-form');
    }

    private static function size(string $path): string
    {
        $disk = Storage::disk(LessonFile::DISK);

        return $disk->exists($path) ? Number::fileSize($disk->size($path)) : __('panel.builder.missing');
    }
}
