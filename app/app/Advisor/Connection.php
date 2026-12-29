<?php

namespace App\Advisor;

use App\Enums\AdvisorProvider;

/** Bitta AI xizmatiga ulanish: manzil, kalit va model. */
final readonly class Connection
{
    public function __construct(
        public AdvisorProvider $provider,
        #[\SensitiveParameter] public ?string $key = null,
        public ?string $url = null,
        public ?string $model = null,
        public float $priceIn = 0,
        public float $priceOut = 0,
        /** Model bir so'rovda ko'ra oladigan token. null: juda katta, hisobga olinmaydi. */
        public ?int $context = null,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function from(AdvisorProvider $provider, #[\SensitiveParameter] array $data): self
    {
        $data = [...$provider->defaults(), ...array_filter($data, fn (mixed $value) => $value !== null)];

        return new self(
            $provider,
            $data['key'] ?? null,
            $provider->url() ?? $data['url'] ?? null,
            $data['model'] ?? null,
            (float) ($data['price_in'] ?? 0),
            (float) ($data['price_out'] ?? 0),
            $provider === AdvisorProvider::Custom ? (int) $data['context'] : null,
        );
    }

    /** Lokal modelga kalit kerak emas. */
    public function isComplete(): bool
    {
        return $this->model !== null && ($this->provider === AdvisorProvider::Custom ? $this->url !== null : $this->key !== null);
    }

    public function host(): string
    {
        return trim((string) parse_url((string) $this->url, PHP_URL_HOST), '[]');
    }

    public function isLocal(): bool
    {
        return $this->provider === AdvisorProvider::Custom && self::isLocalHost($this->host());
    }

    /** Shu kompyuter yoki ichki tarmoq. */
    public static function isLocalHost(string $host): bool
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        return ! str_contains($host, '.') || str_ends_with($host, '.local') || $host === 'host.docker.internal';
    }

    /** Sayt konteynerda ishlaydi: undagi "localhost" kompyuterning o'zi emas. */
    public function endpoint(string $path): string
    {
        $url = preg_replace('#^(https?://)(localhost|127\.0\.0\.1|\[::1\])(?=[:/]|$)#i', '$1host.docker.internal', (string) $this->url);

        return "{$url}/{$path}";
    }

    /** Savollar kimning serveriga ketadi. null: tashqariga chiqmaydi. */
    public function company(): ?string
    {
        return $this->provider->company() ?? ($this->isLocal() || $this->url === null ? null : $this->host());
    }
}
