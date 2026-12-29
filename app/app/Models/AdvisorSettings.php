<?php

namespace App\Models;

use App\Advisor\Connection;
use App\Enums\AdvisorProvider;
use App\Models\Concerns\Translatable;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;

/** Onlayn maslahatchining sozlamalari: bazada bitta qator. */
#[Fillable(['is_enabled', 'provider', 'greeting', 'greeting_ru', 'greeting_en', 'guest_daily_limit', 'user_daily_limit', 'monthly_limit_usd'])]
#[Hidden(['connections'])]
class AdvisorSettings extends Model
{
    use Translatable;

    protected $attributes = [
        'is_enabled' => true,
        'provider' => AdvisorProvider::Claude->value,
        'guest_daily_limit' => 5,
        'user_daily_limit' => 30,
        'monthly_limit_usd' => 5,
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'connections' => 'encrypted:array',
            'provider' => AdvisorProvider::class,
            'guest_daily_limit' => 'integer',
            'user_daily_limit' => 'integer',
            'monthly_limit_usd' => 'integer',
        ];
    }

    public static function current(): self
    {
        return self::query()->oldest('id')->first() ?? new self;
    }

    /** Tanlangan yoki so'ralgan xizmatga ulanish. */
    public function connection(?AdvisorProvider $provider = null): Connection
    {
        $provider ??= $this->provider;

        return Connection::from($provider, $this->details($provider));
    }

    /** APP_KEY almashgan bo'lsa, eski kalitlarni ochib bo'lmaydi: ular yo'q deb hisoblanadi. @return array<string, mixed> */
    public function details(AdvisorProvider $provider): array
    {
        return $this->allDetails()[$provider->value] ?? [];
    }

    /** Boshqa xizmatlarning kaliti joyida qoladi. @param  array<string, mixed>  $data */
    public function connect(AdvisorProvider $provider, #[\SensitiveParameter] array $data): void
    {
        $this->provider = $provider;
        $this->connections = [...$this->allDetails(), $provider->value => $data];
    }

    /** @return array<string, array<string, mixed>> */
    private function allDetails(): array
    {
        try {
            return $this->connections ?? [];
        } catch (DecryptException) {
            return [];
        }
    }

    public function isReady(): bool
    {
        return $this->is_enabled && $this->connection()->isComplete();
    }
}
