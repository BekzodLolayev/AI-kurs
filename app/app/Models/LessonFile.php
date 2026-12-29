<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCourse;
use App\Models\Concerns\HasStoredFile;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'title_ru', 'title_en', 'path', 'position'])]
class LessonFile extends Model implements BelongsToCourse
{
    use HasStoredFile;

    public const EXTENSIONS = ['pdf', 'docx', 'pptx', 'xlsx', 'zip', 'jpg', 'jpeg', 'png', ...self::VIDEOS];

    /** Brauzerning o'zi ko'rsata oladigan videolar. */
    public const VIDEOS = ['mp4', 'webm'];

    /** Panelda fayl turi oldindan tanlanadi: qolganlari "boshqa fayl". */
    private const KINDS = ['video' => self::VIDEOS, 'pdf' => ['pdf']];

    public const DIRECTORY = 'lesson-files';

    public const MAX_KILOBYTES = 20 * 1024;

    public const MAX_VIDEO_KILOBYTES = 100 * 1024;

    /**
     * Darslar bazadan zanjir bo'yicha o'chganda diskdagi fayllar qolib ketmasligi uchun.
     *
     * @param  Closure(Builder<Lesson>): mixed  $lessons
     */
    public static function deleteStored(Closure $lessons): void
    {
        $paths = self::query()->whereHas('lesson', $lessons)->pluck('path')->all();

        Storage::disk(self::DISK)->delete($paths);
    }

    /** @return list<string> */
    public static function extensions(string $kind = ''): array
    {
        return self::KINDS[$kind] ?? self::EXTENSIONS;
    }

    public function isVideo(): bool
    {
        return in_array($this->extension(), self::VIDEOS, true);
    }

    public function owningCourse(): ?Course
    {
        return $this->lesson?->owningCourse();
    }

    /** @param Builder<LessonFile> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->whereHas('lesson', fn (Builder $q) => $q->visibleTo($user));
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
