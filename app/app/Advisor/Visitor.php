<?php

namespace App\Advisor;

use App\Models\AdvisorQuestion;
use App\Models\AdvisorSettings;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** Savol berayotgan odam: tinglovchi, panelga kirgan xodim yoki kirmagan mehmon. */
final readonly class Visitor
{
    private const SESSION = 'advisor_visitor';

    private function __construct(
        public ?User $learner,
        public ?User $staff,
        private string $guest,
    ) {}

    public static function current(Request $request): self
    {
        $learner = Auth::guard('web')->user();
        $staff = Auth::guard('moonshine')->user();
        $staff = $staff instanceof User && $staff->canUsePanel() ? $staff : null;

        if (! $learner && ! $staff && ! $request->session()->has(self::SESSION)) {
            $request->session()->put(self::SESSION, (string) Str::uuid());
        }

        return new self($learner, $staff, (string) $request->session()->get(self::SESSION));
    }

    public function user(): ?User
    {
        return $this->learner ?? $this->staff;
    }

    /** @return array{user_id: ?int, visitor: ?string} */
    public function columns(): array
    {
        return ['user_id' => $this->user()?->id, 'visitor' => $this->user() ? null : $this->guest];
    }

    /** @return Builder<AdvisorQuestion> */
    public function questions(): Builder
    {
        return $this->user()
            ? AdvisorQuestion::query()->where('user_id', $this->user()->id)
            : AdvisorQuestion::query()->whereNull('user_id')->where('visitor', $this->guest);
    }

    public function dailyLimit(AdvisorSettings $settings): int
    {
        return $this->user() ? $settings->user_daily_limit : $settings->guest_daily_limit;
    }

    /** Brauzer suhbatni shu belgi bilan saqlaydi: hisob almashsa, boshqaning suhbati ko'rinmaydi. */
    public function token(): string
    {
        return substr(hash_hmac('sha256', 'advisor:'.($this->user()?->id ?? $this->guest), config('app.key')), 0, 16);
    }
}
