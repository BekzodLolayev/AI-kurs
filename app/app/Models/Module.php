<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCourse;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'title_ru', 'title_en', 'position'])]
class Module extends Model implements BelongsToCourse
{
    use Translatable;

    protected static function booted(): void
    {
        static::deleting(fn (self $module) => LessonFile::deleteStored(
            fn (Builder $lessons) => $lessons->where('module_id', $module->id),
        ));
    }

    public function owningCourse(): ?Course
    {
        return $this->course;
    }

    /** @param Builder<Module> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('course', fn (Builder $q) => $q->visibleTo($user));
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->orderBy('position')->orderBy('id');
    }
}
