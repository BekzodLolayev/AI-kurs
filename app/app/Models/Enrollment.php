<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Enrollment extends Model
{
    public const LAGGING_DAYS = 7;

    protected function casts(): array
    {
        return [
            'last_activity_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @param Builder<Enrollment> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->whereRelation('group', 'curator_id', $user->id)
            ->when($user->isTeacher(), fn (Builder $q) => $q->orWhereRelation('course', 'teacher_id', $user->id)));
    }

    /** Kursni tugatmagan va bir haftadan beri kirmagan. @param Builder<Enrollment> $query */
    public function scopeLagging(Builder $query): void
    {
        $query->whereNull('completed_at')
            ->whereRaw('coalesce(last_activity_at, created_at) < ?', [now()->subDays(self::LAGGING_DAYS)]);
    }

    /**
     * lessons_total, lessons_done va quiz_score (har test bo'yicha eng yuqori
     * balning o'rtachasi) ustunlarini qo'shadi.
     *
     * @param  Builder<Enrollment>  $query
     */
    public function scopeWithResults(Builder $query): void
    {
        $lessons = fn () => DB::table('lessons')
            ->join('modules', 'modules.id', '=', 'lessons.module_id')
            ->whereColumn('modules.course_id', 'enrollments.course_id')
            ->selectRaw('count(*)');

        $best = DB::table('quiz_attempts')
            ->join('quizzes', 'quizzes.id', '=', 'quiz_attempts.quiz_id')
            ->join('modules', 'modules.id', '=', 'quizzes.module_id')
            ->whereColumn('modules.course_id', 'enrollments.course_id')
            ->whereColumn('quiz_attempts.user_id', 'enrollments.user_id')
            ->whereNotNull('quiz_attempts.finished_at')
            ->groupBy('quiz_attempts.quiz_id')
            ->selectRaw('max(quiz_attempts.score) as score');

        $query->addSelect([
            'lessons_total' => $lessons(),
            'lessons_done' => $lessons()
                ->join('lesson_progress', 'lesson_progress.lesson_id', '=', 'lessons.id')
                ->whereColumn('lesson_progress.user_id', 'enrollments.user_id'),
            'quiz_score' => DB::query()->fromSub($best, 'best')->selectRaw('round(avg(best.score))'),
        ]);
    }

    public function progressPercent(): int
    {
        return $this->lessons_total ? (int) floor($this->lessons_done * 100 / $this->lessons_total) : 0;
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasOne<Certificate, $this> */
    public function certificate(): HasOne
    {
        return $this->hasOne(Certificate::class);
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }
}
