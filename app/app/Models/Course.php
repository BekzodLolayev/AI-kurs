<?php

namespace App\Models;

use App\Enums\CourseLevel;
use App\Enums\CourseStatus;
use App\Models\Concerns\HasSlug;
use App\Models\Concerns\Translatable;
use App\Support\Picture;
use Database\Factories\CourseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Validation\ValidationException;

// status va teacher_id ataylab yo'q: ularni faqat server kodi o'zgartiradi.
#[Fillable(['category_id', 'title', 'title_ru', 'title_en', 'slug', 'summary', 'summary_ru', 'summary_en', 'description', 'description_ru', 'description_en', 'level', 'is_sequential', 'cover_path'])]
class Course extends Model
{
    /** @use HasFactory<CourseFactory> */
    use HasFactory, HasSlug, Translatable;

    protected static function booted(): void
    {
        static::deleting(function (self $course) {
            LessonFile::deleteStored(fn (Builder $lessons) => $lessons->whereRelation('module', 'course_id', $course->id));
            $course->books->each->delete();
        });
        static::deleted(fn (self $course) => Picture::delete($course->cover_path));
    }

    protected function slugSource(): string
    {
        return $this->title;
    }

    protected function casts(): array
    {
        return [
            'level' => CourseLevel::class,
            'status' => CourseStatus::class,
            'published_at' => 'datetime',
            'is_sequential' => 'boolean',
        ];
    }

    /** Muqova rasmi. Yo'q bo'lsa, kursning neyron tarmog'i chiziladi. */
    public function coverUrl(): ?string
    {
        return Picture::url($this->cover_path);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** Kurs nomi qaysi tillarga tarjima qilingan bo'lsa, shu tillar. @return list<string> */
    public function languages(): array
    {
        return array_keys(array_filter(self::languageSuffixes(), fn (string $suffix) => filled($this->getAttribute("title{$suffix}"))));
    }

    /** @return HasMany<Module, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<Book, $this> */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasManyThrough<Lesson, Module, $this> */
    public function lessons(): HasManyThrough
    {
        return $this->hasManyThrough(Lesson::class, Module::class);
    }

    /** @return HasManyThrough<Quiz, Module, $this> */
    public function quizzes(): HasManyThrough
    {
        return $this->hasManyThrough(Quiz::class, Module::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** @return HasMany<Group, $this> */
    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    /** Panelda va saytda nashrdan oldin ham ko'ra oladi. O'zgartirish huquqi alohida: isEditableBy. */
    public function isVisibleTo(User $user): bool
    {
        return $user->isMethodist()
            || $this->isManagedBy($user)
            || $this->groups()->where('curator_id', $user->id)->exists();
    }

    public function isManagedBy(User $user): bool
    {
        return $user->isAdmin() || ($user->isTeacher() && $this->teacher_id === $user->id);
    }

    /** Tekshiruvdagi va arxivdagi kursni o'qituvchi o'zgartira olmaydi. */
    public function isEditableBy(User $user): bool
    {
        return $user->isAdmin()
            || ($this->isManagedBy($user) && in_array($this->status, [CourseStatus::Draft, CourseStatus::Published], true));
    }

    /** @throws ValidationException */
    public function submitForReview(): void
    {
        $empty = $this->modules()->doesntHave('lessons')->doesntHave('quizzes')->first();
        $quiz = Quiz::query()->whereRelation('module', 'course_id', $this->id)->doesntHave('questions')->first();

        $problem = match (true) {
            $this->lessons()->doesntExist() => __('panel.course.needs_lesson'),
            $empty !== null => __('panel.course.empty_module', ['title' => $empty->translated('title')]),
            $quiz !== null => __('panel.course.empty_quiz', ['title' => $quiz->translated('title')]),
            default => null,
        };

        if ($problem) {
            throw ValidationException::withMessages(['course' => $problem]);
        }

        $this->moveTo(CourseStatus::Review, ['review_note' => null]);
    }

    public function publish(): void
    {
        $this->moveTo(CourseStatus::Published, [
            'review_note' => null,
            'published_at' => $this->published_at ?? now(),
        ]);
    }

    public function returnToDraft(?string $note = null): void
    {
        $this->moveTo(CourseStatus::Draft, ['review_note' => $note]);
    }

    public function archive(): void
    {
        $this->moveTo(CourseStatus::Archived);
    }

    private function moveTo(CourseStatus $status, array $attributes = []): void
    {
        $this->forceFill([...$attributes, 'status' => $status])->save();
    }

    /** isVisibleTo bilan bir xil qoida. @param Builder<Course> $query */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->isAdmin() || $user->isMethodist()) {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->where('teacher_id', $user->isTeacher() ? $user->id : null)
            ->orWhereRelation('groups', 'curator_id', $user->id));
    }

    /** @param Builder<Course> $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', CourseStatus::Published);
    }

    /** Kurs kartasi uchun kerakli bog'lanishlar. @param Builder<Course> $query */
    public function scopeForCard(Builder $query): void
    {
        $query->with([
            'category',
            'teacher',
            'modules' => fn ($modules) => $modules
                ->withCount('lessons')
                ->withSum('lessons', 'duration_minutes'),
        ]);
    }

    /**
     * Nom va qisqa tavsif bo'yicha, hamma tilda qidiradi. O'zbekcha tutuq belgisining
     * barcha ko'rinishlari bazadagi oddiy ' belgisiga keltiriladi.
     *
     * @param  Builder<Course>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $term = str_replace(['ʻ', 'ʼ', '‘', '’', '`'], "'", $term);
        $words = preg_split('/[\s%_\\\\]+/u', $term, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($words as $word) {
            $query->whereTextLike($word, 'title', 'summary');
        }
    }
}
