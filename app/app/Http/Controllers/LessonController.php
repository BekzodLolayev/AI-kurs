<?php

namespace App\Http\Controllers;

use App\Learning\CoursePath;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonFile;
use App\Models\Quiz;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LessonController extends Controller
{
    public function show(Course $course, Lesson $lesson): Response|RedirectResponse
    {
        $path = CoursePath::forVisitor($course);

        if (! $path->isOpen($lesson)) {
            return self::closed($path);
        }

        $path->recordActivity();
        $lesson->load('files');

        return Inertia::render('Learning/Lesson', [
            'course' => $path->forPage(),
            'lesson' => [
                'id' => $lesson->id,
                'title' => $lesson->translated('title'),
                'minutes' => $lesson->duration_minutes,
                'videoId' => $lesson->youtubeId(),
                // Matn ichidagi HTML olib tashlanadi, faqat Markdown belgilari ishlaydi.
                'html' => Str::markdown((string) $lesson->translated('body'), ['html_input' => 'strip', 'allow_unsafe_links' => false]),
                'files' => $lesson->files->map(fn (LessonFile $file) => [
                    'id' => $file->id,
                    'title' => $file->translated('title'),
                    'type' => Str::upper($file->extension()),
                    'url' => $file->link('lesson-files.show'),
                    'readUrl' => $file->isPdf() ? $file->link('lesson-files.read') : null,
                    'videoUrl' => $file->isVideo() ? $file->link('lesson-files.read') : null,
                ]),
                'isDone' => $path->isDone($lesson),
            ],
            'next' => $path->link($path->after($lesson)),
            'quiz' => self::closedQuiz($path, $lesson),
        ]);
    }

    /** Shu darsdan keyingi yopiq test va uni ochish uchun qolgan boshqa darslar. */
    private static function closedQuiz(CoursePath $path, Lesson $lesson): ?array
    {
        $quiz = $path->after($lesson);

        if (! $quiz instanceof Quiz || ! $path->isLearning() || $path->isOpen($quiz)) {
            return null;
        }

        return [
            'title' => $quiz->translated('title'),
            'left' => $path->lessonsBefore($quiz)->reject(fn (Lesson $other) => $other->is($lesson))->values()->map(fn (Lesson $other) => [
                'id' => $other->id,
                'title' => $other->translated('title'),
                'url' => $path->isOpen($other) ? $path->urlOf($other) : null,
            ]),
        ];
    }

    public function complete(Course $course, Lesson $lesson): RedirectResponse
    {
        $path = CoursePath::forVisitor($course);
        abort_unless($path->isLearning(), 403);

        if (! $path->isOpen($lesson)) {
            return self::closed($path);
        }

        $path->complete($lesson);

        return back();
    }

    public function file(LessonFile $file): BinaryFileResponse
    {
        self::authorizeFile($file);

        return $file->respond();
    }

    /** PDF va video fayl sayt ichida ochiladi. */
    public function read(LessonFile $file): BinaryFileResponse
    {
        self::authorizeFile($file);
        abort_unless($file->isPdf() || $file->isVideo(), 404);

        return $file->respond('inline');
    }

    private static function authorizeFile(LessonFile $file): void
    {
        abort_unless(CoursePath::forVisitor($file->owningCourse())->isOpen($file->lesson), 403);
    }

    /** Yopiq dars yoki test o'rniga odam o'qishi mumkin bo'lgan joyga o'tadi. */
    public static function closed(CoursePath $path, ?Quiz $quiz = null): RedirectResponse
    {
        $next = $path->isLearning() ? ($quiz ? $path->lessonsBefore($quiz)->first() : null) ?? $path->next() : null;

        return redirect($next ? $path->urlOf($next) : route('courses.show', $path->course))
            ->with('status', __(match (true) {
                ! $path->isLearning() => 'site.enroll_first',
                $quiz !== null => 'site.quiz_locked',
                default => 'site.locked',
            }));
    }
}
