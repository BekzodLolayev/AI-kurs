<?php

namespace App\Models;

use App\Enums\AdvisorOutcome;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Maslahatchiga berilgan bitta savol va uning javobi. */
class AdvisorQuestion extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['sources' => 'array', 'outcome' => AdvisorOutcome::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Shu oyda sarflangan pul, dollarning milliondan bir ulushida. */
    public static function spentThisMonth(): int
    {
        return (int) self::query()->where('created_at', '>=', now()->startOfMonth())->sum('cost');
    }

    /** Provayder xatosi odamning kunlik savollaridan hisoblanmaydi. @param Builder<AdvisorQuestion> $query */
    public function scopeCountedToday(Builder $query): void
    {
        $query->where('created_at', '>=', today())->where('outcome', '!=', AdvisorOutcome::Failed);
    }
}
