<?php

namespace App\Http\Controllers;

use App\Enums\CourseStatus;
use App\Learning\CoursePath;
use App\Models\Course;
use App\Models\Enrollment;
use App\Support\JoinIntent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LearningController extends Controller
{
    /** Mening kurslarim. */
    public function index(Request $request): Response
    {
        $rows = $request->user('web')->enrollments()
            ->select('enrollments.*')
            ->withResults()
            ->with(['course' => fn ($course) => $course->forCard(), 'group.curator'])
            ->orderByRaw('completed_at is not null')
            ->latest('last_activity_at')
            ->latest('id')
            ->get();

        return Inertia::render('Learning/Index', [
            'courses' => $rows->map(fn (Enrollment $row) => [
                'slug' => $row->course->slug,
                'title' => $row->course->translated('title'),
                'color' => $row->course->category->color,
                'cover' => $row->course->coverUrl(),
                'lessonsDone' => (int) $row->lessons_done,
                'lessonsTotal' => (int) $row->lessons_total,
                'percent' => $row->progressPercent(),
                'quizScore' => $row->quiz_score === null ? null : (int) $row->quiz_score,
                'completedAt' => $row->completed_at?->format('d.m.Y'),
                'group' => $row->group?->forPage(),
                'isAvailable' => in_array($row->course->status, [CourseStatus::Published, CourseStatus::Archived], true),
            ]),
        ]);
    }

    public function enroll(Request $request, Course $course): RedirectResponse
    {
        abort_unless($course->status === CourseStatus::Published, 404);

        $user = $request->user('web');
        Enrollment::query()->insertOrIgnore([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'last_activity_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->resume($course)->with('status', __('site.enrolled'));
    }

    /** Kurs sahifasidan ro'yxatdan o'tgan odam shu yerga qaytadi va kursga yoziladi. */
    public function join(Request $request, Course $course): RedirectResponse
    {
        return JoinIntent::take($request, $course)
            ? $this->enroll($request, $course)
            : redirect()->route('courses.show', $course);
    }

    /** "Davom ettirish": oxirgi tugallanmagan dars yoki test. */
    public function resume(Course $course): RedirectResponse
    {
        $path = CoursePath::forVisitor($course);
        $next = $path->isLearning() ? $path->next() : null;

        return redirect($next ? $path->urlOf($next) : route('courses.show', $course));
    }
}
