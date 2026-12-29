<?php

namespace App\Http\Controllers;

use App\Learning\CoursePath;
use App\Models\Answer;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as PlainResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class QuizController extends Controller
{
    public function show(Request $request, Course $course, Quiz $quiz): Response|RedirectResponse
    {
        $path = CoursePath::forVisitor($course);

        if ($path->isLearning() && $path->isOpen($quiz)) {
            // Vaqti tugagan ochiq urinish natijaga aylanadi.
            $open = $this->openAttempt($request, $quiz);
            if ($open?->isTimeUp()) {
                $open->finish();
                $path = CoursePath::forVisitor($course);
            }
        }
        if (! $path->isOpen($quiz)) {
            return LessonController::closed($path, $quiz);
        }

        $quiz->load('questions.answers');
        $attempts = $path->isLearning()
            ? QuizAttempt::query()->whereBelongsTo($request->user('web'))->whereBelongsTo($quiz)->oldest('id')->get()
            : collect();
        $finished = $attempts->whereNotNull('finished_at');
        $isPassed = $path->isDone($quiz);
        $left = $path->attemptsLeft($quiz);

        return Inertia::render('Learning/Quiz', [
            'course' => $path->forPage(),
            'quiz' => [
                'id' => $quiz->id,
                'title' => $quiz->translated('title'),
                'questions' => $quiz->questions->count(),
                'passPercent' => $quiz->pass_percent,
                'maxAttempts' => $quiz->max_attempts,
                'minutes' => $quiz->time_limit_minutes,
            ],
            'attempts' => $finished->values()->map(fn (QuizAttempt $attempt) => [
                'id' => $attempt->id,
                'score' => $attempt->score,
                'finishedAt' => $attempt->finished_at->format('d.m.Y H:i'),
            ]),
            'best' => $path->bestScore($quiz),
            'isPassed' => $isPassed,
            'attemptsLeft' => $left,
            'openAttempt' => $attempts->firstWhere('finished_at', null)?->id,
            // To'g'ri javoblar test topshirilgandan keyin ham faqat ular endi foyda bermaydigan paytda ochiladi.
            'review' => $finished->isEmpty() ? null : $this->review($quiz, $finished->last(), $isPassed || $left === 0),
            'next' => $path->link($path->after($quiz)),
            // Kursni tekshirayotgan xodim savollar va to'g'ri javoblarni shu yerda ko'radi.
            'answerKey' => ! $path->isManagerView() ? null : $quiz->questions->map(fn (Question $question) => [
                'id' => $question->id,
                'text' => $question->translated('text'),
                'answers' => $question->answers->map(fn (Answer $answer) => [
                    'id' => $answer->id,
                    'text' => $answer->translated('text'),
                    'isCorrect' => $answer->is_correct,
                ]),
            ]),
        ]);
    }

    public function start(Request $request, Course $course, Quiz $quiz): RedirectResponse
    {
        $path = CoursePath::forVisitor($course);
        abort_unless($path->isLearning(), 403);

        if (! $path->isOpen($quiz) || $quiz->questions()->doesntExist()) {
            return LessonController::closed($path, $quiz);
        }

        $attempt = DB::transaction(function () use ($request, $path, $quiz) {
            // Ikki marta bosilganda bitta urinish ochilsin.
            Enrollment::query()->lockForUpdate()->find($path->enrollment->id);
            $open = $this->openAttempt($request, $quiz);

            if ($open && ! $open->isTimeUp()) {
                return $open;
            }
            $open?->finish();

            $used = QuizAttempt::query()->whereBelongsTo($request->user('web'))->whereBelongsTo($quiz)->count();
            if ($used >= $quiz->max_attempts) {
                return null;
            }

            $new = new QuizAttempt;
            $new->user()->associate($request->user('web'));
            $new->quiz()->associate($quiz);
            $new->started_at = now();
            $new->save();

            return $new;
        });

        return $attempt
            ? redirect()->route('attempts.show', $attempt)
            : redirect()->route('quizzes.show', [$course, $quiz])->with('status', __('site.no_attempts'));
    }

    public function attempt(Request $request, QuizAttempt $attempt): Response|RedirectResponse
    {
        $course = $this->ownCourse($request, $attempt);

        if ($attempt->finished_at || $attempt->isTimeUp()) {
            return $this->close($course, $attempt);
        }

        return Inertia::render('Learning/Attempt', [
            'course' => ['slug' => $course->slug, 'title' => $course->translated('title')],
            'title' => $attempt->quiz->translated('title'),
            'attempt' => [
                'id' => $attempt->id,
                'secondsLeft' => $attempt->secondsLeft(),
                'answers' => (object) ($attempt->answers ?? []),
            ],
            // is_correct bu yerda ataylab yo'q.
            'questions' => $attempt->quiz->questions->map(fn (Question $question) => [
                'id' => $question->id,
                'text' => $question->translated('text'),
                'isMultiple' => $question->type->value === 'multiple',
                'answers' => $question->answers->map(fn (Answer $answer) => ['id' => $answer->id, 'text' => $answer->translated('text')]),
            ]),
        ]);
    }

    /** Har bir belgilashda saqlanadi: brauzer yopilsa ham javoblar yo'qolmaydi. */
    public function save(Request $request, QuizAttempt $attempt): PlainResponse
    {
        $this->ownCourse($request, $attempt);
        $data = $request->validate(['answers' => ['present', 'array', 'max:500']]);

        return response()->noContent($attempt->saveAnswers($data['answers']) ? 204 : 409);
    }

    public function submit(Request $request, QuizAttempt $attempt): RedirectResponse
    {
        $course = $this->ownCourse($request, $attempt);
        $data = $request->validate(['answers' => ['present', 'array', 'max:500']]);

        return $this->close($course, $attempt, $data['answers']);
    }

    private function close(Course $course, QuizAttempt $attempt, ?array $answers = null): RedirectResponse
    {
        $justTimedOut = ! $attempt->finished_at && $attempt->isTimeUp();
        $attempt->finish($answers);
        $to = redirect()->route('quizzes.show', [$course, $attempt->quiz]);

        return $justTimedOut ? $to->with('status', __('site.time_up')) : $to;
    }

    private function ownCourse(Request $request, QuizAttempt $attempt): Course
    {
        abort_unless($attempt->user_id === $request->user('web')->id, 404);
        $attempt->load('quiz.questions.answers', 'quiz.module.course');

        return $attempt->quiz->owningCourse();
    }

    private function openAttempt(Request $request, Quiz $quiz): ?QuizAttempt
    {
        return QuizAttempt::query()
            ->whereBelongsTo($request->user('web'))
            ->whereBelongsTo($quiz)
            ->whereNull('finished_at')
            ->first();
    }

    private function review(Quiz $quiz, QuizAttempt $attempt, bool $reveal): array
    {
        return [
            'score' => $attempt->score,
            'isPassed' => $attempt->score >= $quiz->pass_percent,
            'isRevealed' => $reveal,
            'questions' => $quiz->questions->map(fn (Question $question) => [
                'id' => $question->id,
                'text' => $question->translated('text'),
                'isRight' => $attempt->isRight($question),
                'answers' => $question->answers->map(fn (Answer $answer) => [
                    'id' => $answer->id,
                    'text' => $answer->translated('text'),
                    'isChosen' => in_array($answer->id, $attempt->answers[$question->id] ?? [], true),
                    ...($reveal ? ['isCorrect' => $answer->is_correct] : []),
                ]),
            ]),
        ];
    }
}
