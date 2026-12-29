<?php

namespace App\Learning;

use App\Enums\CourseStatus;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/** Bitta odamning bitta kursdagi yo'li: nima ochiq, nima tugagan, keyin nima. */
final class CoursePath
{
    public readonly ?Enrollment $enrollment;

    /** @var array<int, true> */
    private array $doneLessons = [];

    /** @var array<int, object{best: ?int, used: int}> */
    private array $attempts = [];

    /** @param  bool  $isManager  O'qituvchi yoki administrator: hammasini ko'radi, lekin o'tmaydi. */
    public function __construct(
        public readonly Course $course,
        private readonly ?User $learner,
        private readonly bool $isManager = false,
    ) {
        // Savolsiz test tinglovchiga ko'rinmaydi, aks holda kursni yakunlab bo'lmasdi.
        $course->load(['modules.lessons', 'modules.quizzes' => fn ($quizzes) => $quizzes->has('questions')]);

        $this->enrollment = $learner
            ? $course->enrollments()->whereBelongsTo($learner)->first()
            : null;

        if ($this->enrollment) {
            $this->doneLessons = DB::table('lesson_progress')
                ->where('user_id', $learner->id)
                ->whereIn('lesson_id', $this->lessons()->pluck('id'))
                ->pluck('lesson_id')
                ->mapWithKeys(fn ($id) => [(int) $id => true])
                ->all();
            $this->attempts = DB::table('quiz_attempts')
                ->where('user_id', $learner->id)
                ->whereIn('quiz_id', $this->quizzes()->pluck('id'))
                ->groupBy('quiz_id')
                ->selectRaw('quiz_id, max(score) as best, count(*) as used')
                ->get()
                ->keyBy('quiz_id')
                ->all();
        }
    }

    /** Joriy so'rovdagi odam uchun. Unga ko'rinmaydigan kurs 404 beradi. */
    public static function forVisitor(Course $course): self
    {
        $manager = Auth::guard('moonshine')->user();
        $path = new self($course, Auth::guard('web')->user(), (bool) $manager?->can('view', $course));
        abort_unless($path->isVisible(), 404);

        return $path;
    }

    private function isVisible(): bool
    {
        return $this->isManager
            || $this->course->status === CourseStatus::Published
            || $this->isOpenToEnrolled();
    }

    /** Arxivlangan kurs katalogdan chiqadi, lekin yozilganlar uni oxirigacha o'ta oladi. */
    private function isOpenToEnrolled(): bool
    {
        return $this->enrollment !== null
            && in_array($this->course->status, [CourseStatus::Published, CourseStatus::Archived], true);
    }

    public function isLearning(): bool
    {
        return $this->isOpenToEnrolled();
    }

    public function isManagerView(): bool
    {
        return $this->isManager && ! $this->isLearning();
    }

    /** Kitoblar kursga yozilganlarga va kursni boshqaradiganlarga ochiq. */
    public function canReadBooks(): bool
    {
        return $this->isLearning() || $this->isManagerView();
    }

    /** @return Collection<int, Lesson> */
    public function lessons(): Collection
    {
        return $this->course->modules->flatMap->lessons;
    }

    /** @return Collection<int, Quiz> */
    public function quizzes(): Collection
    {
        return $this->course->modules->flatMap->quizzes;
    }

    /** @return list<Lesson|Quiz> */
    private function steps(): array
    {
        return $this->course->modules
            ->flatMap(fn (Module $module) => [...$module->lessons, ...$module->quizzes])
            ->all();
    }

    public function isDone(Lesson|Quiz $step): bool
    {
        return $step instanceof Lesson
            ? isset($this->doneLessons[$step->id])
            : $this->bestScore($step) !== null && $this->bestScore($step) >= $step->pass_percent;
    }

    public function bestScore(Quiz $quiz): ?int
    {
        $best = $this->attempts[$quiz->id]->best ?? null;

        return $best === null ? null : (int) $best;
    }

    public function attemptsLeft(Quiz $quiz): int
    {
        return max(0, $quiz->max_attempts - (int) ($this->attempts[$quiz->id]->used ?? 0));
    }

    /** Testlarning eng yaxshi natijalari o'rtachasi. */
    public function averageScore(): ?int
    {
        $scores = $this->quizzes()->map(fn (Quiz $quiz) => $this->bestScore($quiz))->filter(fn (?int $score) => $score !== null);

        return $scores->isEmpty() ? null : (int) round($scores->avg());
    }

    /**
     * Test ochilishi uchun hali tugatilishi kerak bo'lgan darslar: ketma-ket kursda
     * testgacha bo'lgan hammasi, erkin kursda o'z modulidagilar.
     *
     * @return Collection<int, Lesson>
     */
    public function lessonsBefore(Quiz $quiz): Collection
    {
        $lessons = $this->course->is_sequential
            ? collect($this->steps())->takeUntil(fn (Lesson|Quiz $step) => $step->is($quiz))->whereInstanceOf(Lesson::class)
            : $this->lessons()->where('module_id', $quiz->module_id);

        return $lessons->reject(fn (Lesson $lesson) => $this->isDone($lesson))->values();
    }

    /**
     * Ketma-ket kursda dars o'zidan oldingi hamma dars tugagach ochiladi. Test
     * har qanday kursda darslaridan keyin ochiladi. Testdan o'tolmaslik keyingi
     * darsni to'xtatmaydi: urinishlari tugagan odam kursda qotib qolmasin.
     */
    public function isOpen(Lesson|Quiz $step): bool
    {
        if ($this->isManagerView() || ($step instanceof Lesson && $step->is_preview)) {
            return true;
        }
        if (! $this->isLearning()) {
            return false;
        }
        if ($step instanceof Quiz) {
            return isset($this->attempts[$step->id]) || $this->lessonsBefore($step)->isEmpty();
        }
        if (! $this->course->is_sequential || $this->isDone($step)) {
            return true;
        }

        foreach ($this->steps() as $other) {
            if ($other->is($step)) {
                return true;
            }
            if ($other instanceof Lesson && ! $this->isDone($other)) {
                return false;
            }
        }

        return false;
    }

    /** "Davom ettirish" ochadigan joy. */
    public function next(): Lesson|Quiz|null
    {
        foreach ($this->steps() as $step) {
            if (! $this->isDone($step) && $this->isOpen($step) && ($step instanceof Lesson || $this->attemptsLeft($step) > 0)) {
                return $step;
            }
        }

        return null;
    }

    public function after(Lesson|Quiz $step): Lesson|Quiz|null
    {
        $steps = $this->steps();

        foreach ($steps as $i => $other) {
            if ($other->is($step)) {
                return $steps[$i + 1] ?? null;
            }
        }

        return null;
    }

    public function urlOf(Lesson|Quiz $step): string
    {
        return $step instanceof Lesson
            ? route('lessons.show', [$this->course, $step])
            : route('quizzes.show', [$this->course, $step]);
    }

    /** @return array{title: string, url: string, isQuiz: bool}|null */
    public function link(Lesson|Quiz|null $step): ?array
    {
        return $step && $this->isOpen($step)
            ? ['title' => $step->translated('title'), 'url' => $this->urlOf($step), 'isQuiz' => $step instanceof Quiz]
            : null;
    }

    public function lessonsDone(): int
    {
        return count($this->doneLessons);
    }

    public function percent(): int
    {
        $total = $this->lessons()->count();

        return $total ? intdiv($this->lessonsDone() * 100, $total) : 0;
    }

    private function isComplete(): bool
    {
        return $this->lessons()->isNotEmpty()
            && collect($this->steps())->every(fn (Lesson|Quiz $step) => $this->isDone($step));
    }

    public function recordActivity(): void
    {
        if (! $this->enrollment) {
            return;
        }

        $this->enrollment->last_activity_at = now();
        // Bir marta yakunlangan kurs keyin yangi dars qo'shilsa ham yakunlanganicha qoladi.
        if ($this->isComplete()) {
            $this->enrollment->completed_at ??= now();
        }
        $this->enrollment->save();
    }

    public function complete(Lesson $lesson): void
    {
        DB::table('lesson_progress')->insertOrIgnore([
            'user_id' => $this->learner->id,
            'lesson_id' => $lesson->id,
            'completed_at' => now(),
        ]);
        $this->doneLessons[$lesson->id] = true;
        $this->recordActivity();
    }

    /** Kurs va dars sahifalaridagi dastur. */
    public function outline(): array
    {
        $step = fn (Lesson|Quiz $step) => [
            'id' => $step->id,
            'title' => $step->translated('title'),
            'isDone' => $this->isDone($step),
            'url' => $this->isOpen($step) ? $this->urlOf($step) : null,
        ];

        return $this->course->modules->map(fn (Module $module) => [
            'id' => $module->id,
            'title' => $module->translated('title'),
            'minutes' => (int) $module->lessons->sum('duration_minutes'),
            // Dars matni va video havolasi bu yerda berilmaydi.
            'lessons' => $module->lessons->map(fn (Lesson $lesson) => [
                ...$step($lesson),
                'minutes' => $lesson->duration_minutes,
                'isPreview' => $lesson->is_preview,
            ])->all(),
            'quizzes' => $module->quizzes->map($step)->all(),
        ])->all();
    }

    /** Dars va test sahifalarining umumiy qismi. */
    public function forPage(): array
    {
        return [
            'slug' => $this->course->slug,
            'title' => $this->course->translated('title'),
            'color' => $this->course->category->color,
            'cover' => $this->course->coverUrl(),
            'modules' => $this->outline(),
            'percent' => $this->percent(),
            'lessonsDone' => $this->lessonsDone(),
            'isLearning' => $this->isLearning(),
            'isManagerView' => $this->isManagerView(),
            'isCompleted' => $this->enrollment?->completed_at !== null,
        ];
    }
}
