<?php

namespace App\Models\Concerns;

use App\Models\Course;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** Kurs ichidagi qism: modul, dars, fayl, test yoki savol. */
interface BelongsToCourse
{
    public function owningCourse(): ?Course;

    /** @param Builder<static> $query */
    public function scopeVisibleTo(Builder $query, User $user): void;
}
