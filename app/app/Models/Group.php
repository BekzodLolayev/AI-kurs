<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Kursni birga o'qiydigan guruh (oqim). */
#[Fillable(['course_id', 'curator_id', 'name', 'name_ru', 'name_en', 'starts_at', 'ends_at', 'schedule', 'schedule_ru', 'schedule_en'])]
class Group extends Model
{
    use Translatable;

    protected function casts(): array
    {
        return ['starts_at' => 'date', 'ends_at' => 'date'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<User, $this> */
    public function curator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'curator_id');
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** O'z guruhi yoki o'z kursining guruhi. @param Builder<Group> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin()) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('curator_id', $user->id)
            ->when($user->isTeacher(), fn (Builder $q) => $q->orWhereRelation('course', 'teacher_id', $user->id)));
    }

    /**
     * Tinglovchilarni email bo'yicha kursga yozadi va guruhga qo'shadi.
     * Kursning boshqa guruhidagi tinglovchi shu guruhga o'tadi, natijalari o'zgarmaydi.
     *
     * @return array{added: int, unknown: list<string>}
     */
    public function addLearners(string $emails): array
    {
        $emails = collect(preg_split('/[\s,;]+/u', Str::lower($emails), -1, PREG_SPLIT_NO_EMPTY) ?: [])->unique();
        $learners = User::query()
            ->whereIn('email', $emails)
            ->where('role', UserRole::Learner)
            ->pluck('email', 'id');

        DB::transaction(function () use ($learners) {
            Enrollment::query()->insertOrIgnore($learners->keys()->map(fn (int $id) => [
                'user_id' => $id,
                'course_id' => $this->course_id,
                'created_at' => now(),
                'updated_at' => now(),
            ])->all());

            Enrollment::query()
                ->where('course_id', $this->course_id)
                ->whereIn('user_id', $learners->keys())
                ->update(['group_id' => $this->id]);
        });

        return ['added' => $learners->count(), 'unknown' => $emails->diff($learners)->values()->all()];
    }

    /** @return array{name: string, curator: ?string, startsAt: string, endsAt: ?string, schedule: ?string} */
    public function forPage(): array
    {
        return [
            'name' => $this->translated('name'),
            'curator' => $this->curator?->fullName(),
            'startsAt' => $this->starts_at->format('d.m.Y'),
            'endsAt' => $this->ends_at?->format('d.m.Y'),
            'schedule' => $this->translated('schedule'),
        ];
    }
}
