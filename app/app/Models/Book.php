<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCourse;
use App\Models\Concerns\HasStoredFile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Kurs kitobi: PDF, saytda varaqlab o'qiladi. */
#[Fillable(['title', 'title_ru', 'title_en', 'path', 'position'])]
class Book extends Model implements BelongsToCourse
{
    use HasStoredFile;

    public const DIRECTORY = 'books';

    public const MAX_KILOBYTES = 100 * 1024;

    public function owningCourse(): ?Course
    {
        return $this->course;
    }

    /** @param Builder<Book> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('course', fn (Builder $q) => $q->visibleTo($user));
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
