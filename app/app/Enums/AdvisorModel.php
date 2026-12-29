<?php

namespace App\Enums;

/** Narxlar: 1 million token uchun dollar, https://platform.claude.com/docs/en/about-claude/pricing (2026-yil dekabr). */
enum AdvisorModel: string
{
    case Haiku = 'claude-haiku-5-5';
    case Sonnet = 'claude-sonnet-5-6';
    case Opus = 'claude-opus-5-6';

    /** Haiku shundan uzun so'rovda qimmatroq hisoblanadi. */
    private const HAIKU_LONG = 100_000;

    public function toString(): string
    {
        return __("panel.advisor.model.{$this->name}");
    }

    /** Rad etilgan savolni Anthropic boshqa modelga o'zi uzatadi. Haiku buni qo'llamaydi. */
    public function hasFallback(): bool
    {
        return $this !== self::Haiku;
    }

    /** Dollarning milliondan bir ulushida, yuqoriga yaxlitlanadi. */
    public function cost(int $input, int $output, int $cacheWrite, int $cacheRead): int
    {
        [$in, $out, $write, $read] = match ($this) {
            self::Haiku => [0.10, 0.50, 0.125, 0.01],
            self::Sonnet => [2, 10, 2.50, 0.10],
            self::Opus => [4, 20, 5, 0.20],
        };
        $times = $this === self::Haiku && $input + $cacheWrite + $cacheRead > self::HAIKU_LONG ? 5 : 1;

        return (int) ceil($times * ($input * $in + $output * $out + $cacheWrite * $write + $cacheRead * $read));
    }

    /** Zaxira modelga o'tgan savol: qaysi biri javob bergani oldindan noma'lum, eng qimmati olinadi. */
    public static function fallbackCost(int $input, int $output, int $cacheWrite, int $cacheRead): int
    {
        return (int) ceil($input * 5 + $output * 25 + $cacheWrite * 6.25 + $cacheRead * 0.50);
    }
}
