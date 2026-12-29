<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Http\Middleware\SetLocale;
use App\Notifications\ChoosePassword;
use App\Notifications\ConfirmEmail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

// role va blocked_at ataylab yo'q: ularni faqat administrator o'zgartiradi.
#[Fillable(['name', 'surname', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['role' => 'learner'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'blocked_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /** Pochta ulanmaguncha tasdiqlash xati bormaydi, shuning uchun u talab ham qilinmaydi. */
    public function hasVerifiedEmail(): bool
    {
        return $this->email_verified_at !== null || config('mail.default') === 'log';
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new ConfirmEmail);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ChoosePassword($token));
    }

    /** Parol almashganda boshqa qurilmalardagi seanslarni yopadi. */
    public function endSessions(?string $except = null): void
    {
        DB::table('sessions')
            ->where('user_id', $this->id)
            ->when($except, fn ($q) => $q->where('id', '!=', $except))
            ->delete();
    }

    /** Xatlar tili. Tanlanmagan bo'lsa, saytning asosiy tili. */
    public function preferredLocale(): string
    {
        return $this->locale ?? SetLocale::DEFAULT;
    }

    public function rememberLocale(string $locale): void
    {
        if ($this->locale !== $locale) {
            $this->forceFill(['locale' => $locale])->saveQuietly();
        }
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? '/storage/'.$this->avatar_path : null;
    }

    public function isLearner(): bool
    {
        return $this->role === UserRole::Learner;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isTeacher(): bool
    {
        return $this->role === UserRole::Teacher;
    }

    public function isCurator(): bool
    {
        return $this->role === UserRole::Curator;
    }

    public function isMethodist(): bool
    {
        return $this->role === UserRole::Methodist;
    }

    public function isBlocked(): bool
    {
        return $this->blocked_at !== null;
    }

    public function canUsePanel(): bool
    {
        return ! $this->isBlocked() && ! $this->isLearner();
    }

    /** Kurs tayyorlaydi. */
    public function canAuthor(): bool
    {
        return $this->canUsePanel() && ($this->isAdmin() || $this->isTeacher());
    }

    /** Kurslarni tekshiradi, nashr qiladi va arxivlaydi. */
    public function canReview(): bool
    {
        return $this->canUsePanel() && ($this->isAdmin() || $this->isMethodist());
    }

    /** Guruhlar va tinglovchilar natijasini ko'radi. Qaysilarini, buni visibleTo belgilaydi. */
    public function canSeeResults(): bool
    {
        return $this->canUsePanel() && ! $this->isMethodist();
    }

    public function fullName(): string
    {
        return trim("{$this->name} {$this->surname}");
    }
}
