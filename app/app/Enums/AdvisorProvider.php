<?php

namespace App\Enums;

/** Maslahatchi javobni qaysi AI xizmatidan oladi. */
enum AdvisorProvider: string
{
    case Claude = 'claude';
    case Gemini = 'gemini';
    case OpenAi = 'openai';
    /** OpenAI bilan bir xil ishlaydigan istalgan xizmat: OpenRouter, DeepSeek, shu kompyuterdagi Ollama yoki LM Studio. */
    case Custom = 'custom';

    public function toString(): string
    {
        return __("panel.advisor.provider.{$this->value}");
    }

    /** Oynada "savollar qayerda qayta ishlanadi" degan joyga chiqadi. */
    public function company(): ?string
    {
        return match ($this) {
            self::Claude => 'Anthropic',
            self::Gemini => 'Google',
            self::OpenAi => 'OpenAI',
            self::Custom => null,
        };
    }

    public function url(): ?string
    {
        return match ($this) {
            self::Gemini => 'https://generativelanguage.googleapis.com/v1beta/openai',
            self::OpenAi => 'https://api.openai.com/v1',
            self::Claude, self::Custom => null,
        };
    }

    /** Boshlang'ich model va narx (1 million token, dollar): https://ai.google.dev/gemini-api/docs/pricing (2026-yil dekabr). @return array<string, mixed> */
    public function defaults(): array
    {
        return match ($this) {
            self::Claude => ['model' => AdvisorModel::Sonnet->value],
            self::Gemini => ['model' => 'gemini-helium', 'price_in' => 1.5, 'price_out' => 7.5],
            self::OpenAi => [],
            self::Custom => ['context' => 8192],
        };
    }
}
