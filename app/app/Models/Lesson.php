<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCourse;
use App\Models\Concerns\Translatable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use RuntimeException;

#[Fillable(['title', 'title_ru', 'title_en', 'body', 'body_ru', 'body_en', 'video_url', 'video_url_ru', 'video_url_en', 'duration_minutes', 'position', 'is_preview'])]
class Lesson extends Model implements BelongsToCourse
{
    use Translatable;

    protected function casts(): array
    {
        return ['is_preview' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(fn (self $lesson) => LessonFile::deleteStored(
            fn (Builder $lessons) => $lessons->whereKey($lesson->id),
        ));
    }

    public const YOUTUBE = '~^https://(?:(?:www\.|m\.)?youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([\w-]{11})(?:[?&#/].*)?$~';

    public function youtubeId(): ?string
    {
        return preg_match(self::YOUTUBE, (string) $this->translated('video_url'), $match) ? $match[1] : null;
    }

    public function owningCourse(): ?Course
    {
        return $this->module?->course;
    }

    /** @param Builder<Lesson> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('module', fn (Builder $q) => $q->visibleTo($user));
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class);
    }

    /** Yangi darsga birinchi faylni qo'shadi, nomi darsniki bilan bir xil. */
    public function attach(UploadedFile $file): self
    {
        $this->files()->create([
            ...$this->only(['title', 'title_ru', 'title_en']),
            'path' => $file->store(LessonFile::DIRECTORY, LessonFile::DISK) ?: throw new RuntimeException('Fayl saqlanmadi.'),
            'position' => 1,
        ]);

        return $this;
    }

    /** @return HasMany<LessonFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(LessonFile::class)->orderBy('position')->orderBy('id');
    }
}
