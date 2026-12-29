<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Learning\CoursePath;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class QuizAttempt extends Model
{
    /** Brauzer vaqt tugagan zahoti yuboradi, so'rov yo'lda kechikishi mumkin. */
    private const GRACE_SECONDS = 15;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'answers' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deadline(): ?Carbon
    {
        $minutes = $this->quiz->time_limit_minutes;

        return $minutes ? $this->started_at->copy()->addMinutes($minutes) : null;
    }

    public function secondsLeft(): ?int
    {
        $deadline = $this->deadline();

        return $deadline ? max(0, (int) now()->diffInSeconds($deadline)) : null;
    }

    public function isTimeUp(int $grace = 0): bool
    {
        return (bool) $this->deadline()?->copy()->addSeconds($grace)->isPast();
    }

    public function acceptsAnswers(): bool
    {
        return $this->finished_at === null && ! $this->isTimeUp(self::GRACE_SECONDS);
    }

    /** Faqat shu testdagi savol va variantlarni qoldiradi. @return array<int, list<int>> */
    public function clean(array $input): array
    {
        $clean = [];

        foreach ($this->quiz->questions as $question) {
            $chosen = array_map(
                fn (mixed $id) => is_scalar($id) ? (int) $id : 0,
                array_values((array) ($input[$question->id] ?? [])),
            );
            $valid = $question->answers->modelKeys();
            $chosen = array_values(array_unique(array_intersect($chosen, $valid)));

            if ($question->type !== QuestionType::Multiple) {
                $chosen = array_slice($chosen, 0, 1);
            }
            if ($chosen !== []) {
                $clean[$question->id] = $chosen;
            }
        }

        return $clean;
    }

    public function saveAnswers(array $input): bool
    {
        return DB::transaction(function () use ($input) {
            $fresh = self::query()->lockForUpdate()->find($this->id);

            if (! $fresh?->acceptsAnswers()) {
                return false;
            }

            $fresh->answers = $fresh->clean($input);

            return $fresh->save();
        });
    }

    /** Baholaydi va yopadi. Vaqtidan kech kelgan javoblar emas, oxirgi saqlanganlari hisobga olinadi. */
    public function finish(?array $input = null): void
    {
        DB::transaction(function () use ($input) {
            $fresh = self::query()->lockForUpdate()->find($this->id);

            if (! $fresh || $fresh->finished_at) {
                return;
            }
            if ($input !== null && $fresh->acceptsAnswers()) {
                $fresh->answers = $fresh->clean($input);
            }

            $questions = $fresh->quiz->questions;
            $right = $questions->filter(fn (Question $question) => $fresh->isRight($question))->count();
            $deadline = $fresh->deadline();

            // Pastga yaxlitlanadi: 69,9% hech qachon 70% bo'lib ko'rinmaydi.
            $fresh->score = $questions->isEmpty() ? 0 : intdiv($right * 100, $questions->count());
            $fresh->finished_at = $deadline?->isPast() ? $deadline : now();
            $fresh->save();
        });

        $this->refresh();

        if ($course = $this->quiz->owningCourse()) {
            (new CoursePath($course, $this->user))->recordActivity();
        }
    }

    /** Savol faqat hamma to'g'ri variant va faqat ular belgilanganda to'g'ri hisoblanadi. */
    public function isRight(Question $question): bool
    {
        $correct = $question->answers->where('is_correct', true)->modelKeys();
        $chosen = $this->answers[$question->id] ?? [];

        return $correct !== [] && count($correct) === count($chosen) && array_diff($correct, $chosen) === [];
    }

    /** Brauzer yopilib qolgan bo'lsa ham vaqti tugagan urinishlar natijasiz qolmaydi. */
    public static function finishExpired(): void
    {
        self::query()
            ->whereNull('finished_at')
            ->whereHas('quiz', fn (Builder $quiz) => $quiz->whereNotNull('time_limit_minutes'))
            ->with('quiz')
            ->lazyById()
            ->filter(fn (self $attempt) => $attempt->isTimeUp(self::GRACE_SECONDS))
            ->each(fn (self $attempt) => $attempt->finish());
    }
}
