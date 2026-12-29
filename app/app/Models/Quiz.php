<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCourse;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'title_ru', 'title_en', 'pass_percent', 'max_attempts', 'time_limit_minutes', 'position'])]
class Quiz extends Model implements BelongsToCourse
{
    use Translatable;

    public function owningCourse(): ?Course
    {
        return $this->module?->course;
    }

    /** @param Builder<Quiz> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('module', fn (Builder $q) => $q->visibleTo($user));
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** @return HasMany<Question, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position')->orderBy('id');
    }
}
