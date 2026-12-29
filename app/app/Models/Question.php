<?php

namespace App\Models;

use App\Enums\QuestionType;
use App\Models\Concerns\BelongsToCourse;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['type', 'text', 'text_ru', 'text_en', 'position'])]
class Question extends Model implements BelongsToCourse
{
    use Translatable;

    protected function casts(): array
    {
        return ['type' => QuestionType::class];
    }

    public function owningCourse(): ?Course
    {
        return $this->quiz?->owningCourse();
    }

    /** @param Builder<Question> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('quiz', fn (Builder $q) => $q->visibleTo($user));
    }

    /** @return BelongsTo<Quiz, $this> */
    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Quiz::class);
    }

    /** @return HasMany<Answer, $this> */
    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class)->orderBy('id');
    }
}
