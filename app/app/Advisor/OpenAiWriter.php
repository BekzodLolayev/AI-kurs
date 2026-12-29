<?php

namespace App\Advisor;

use App\Enums\AdvisorProvider;
use Closure;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** "chat/completions" usulida ishlaydigan xizmatlar: Gemini, OpenAI, OpenRouter, DeepSeek, Ollama, LM Studio va boshqalar. */
final class OpenAiWriter implements Writer
{
    /** Hamma xizmat ham tushunmaydigan sozlamalar: xato bersa, ularsiz qayta so'raladi. */
    private const OPTIONAL = ['stream_options', 'reasoning_effort', 'max_tokens', 'max_completion_tokens'];

    private const MAX_TOKENS = 6000;

    /** Sahifadagi tavsiyalar uchun shuncha model nomi yetadi. */
    private const MAX_MODELS = 500;

    /** Matn yozmaydigan modellar: ovoz, rasm, video, qidiruv va boshqalar. */
    private const NOT_FOR_CHAT = '/(^|[^a-z])(tts|audio|transcribe|whisper|speech|live|realtime|translate|image|imagen|banana|dall-e|sora|veo|gemini-omni|video|lyria|genie|robotics|embed|embedding|embeddings|moderation|rerank|aqa|decision|computer-use|customtools|antigravity|deep-research)([^a-z]|$)/i';

    /** Javob boshlangani hali aniq bo'lmagan matn. null: boshlangan. */
    private ?string $head = '';

    private bool $isRefused = false;

    /** @var array<string, mixed>|null */
    private ?array $usage = null;

    private int $charsIn = 0;

    private int $charsOut = 0;

    /** @var list<string> */
    private array $models = [];

    public function __construct(private readonly Connection $connection) {}

    public function write(array $system, array $messages): Generator
    {
        $messages = [['role' => 'system', 'content' => implode("\n\n", $system)], ...$messages];
        $limit = $this->connection->context ? min(self::MAX_TOKENS, intdiv($this->connection->context, 4)) : self::MAX_TOKENS;

        $response = $this->chat([
            'model' => $this->connection->model,
            'messages' => $messages,
            'stream' => true,
            'stream_options' => ['include_usage' => true],
            // OpenAI eski nomni yangi modellarida qabul qilmaydi, boshqalar esa aksincha.
            ($this->connection->provider === AdvisorProvider::OpenAi ? 'max_completion_tokens' : 'max_tokens') => $limit,
            ...($this->connection->provider === AdvisorProvider::Gemini ? ['reasoning_effort' => 'low'] : []),
        ], $this->http($this->connection->isLocal() ? 180 : 60)->withOptions(['stream' => true]));

        $this->charsIn = array_sum(array_map(fn (array $message) => mb_strlen($message['content']), $messages));
        $isFinished = false;

        foreach ($this->events($response) as $event) {
            if (isset($event['error'])) {
                throw new ServiceFailure((int) ($event['error']['code'] ?? 0), 'stream_error');
            }
            $this->usage = $event['usage'] ?? $this->usage;
            $choice = $event['choices'][0] ?? [];
            $text = $choice['delta']['content'] ?? '';

            if (is_string($text) && $text !== '') {
                $this->charsOut += mb_strlen($text);
                $visible = $this->withoutThinking($text);
                if ($visible !== '') {
                    yield $visible;
                }
            }
            if ($reason = $choice['finish_reason'] ?? null) {
                $isFinished = true;
                $this->isRefused = $reason === 'content_filter';
            }
        }

        if (! $isFinished) {
            throw new RuntimeException('incomplete');
        }
    }

    public function isRefused(): bool
    {
        return $this->isRefused;
    }

    /** Xizmat sarfni aytmasa, matn uzunligidan taxmin qilinadi: chegara baribir ishlasin. */
    public function spent(): array
    {
        if ($this->charsIn === 0) {
            return [];
        }

        $input = (int) ($this->usage['prompt_tokens'] ?? intdiv($this->charsIn, 3));
        // Ba'zi xizmatlar o'ylashga ketgan tokenni faqat umumiy songa qo'shadi.
        $output = max(
            (int) ($this->usage['completion_tokens'] ?? intdiv($this->charsOut, 3)),
            (int) ($this->usage['total_tokens'] ?? 0) - $input,
        );

        return [
            'input_tokens' => $input,
            'output_tokens' => $output,
            'cost' => (int) ceil($input * $this->connection->priceIn + $output * $this->connection->priceOut),
        ];
    }

    public function problem(): ?string
    {
        if ($problem = $this->loadModels()) {
            return $problem;
        }

        $model = (string) $this->connection->model;

        if ($this->models !== [] && ! array_intersect([$model, "{$model}:latest"], $this->models)) {
            return __('panel.advisor.check_names', ['names' => implode(', ', array_slice(self::forSuggestions($this->models), 0, 8))]);
        }
        if (! self::isForChat($model)) {
            return __('panel.advisor.check_not_chat', ['model' => $model]);
        }

        // Ro'yxat kalitsiz ham ochilishi mumkin, shuning uchun kichik savol beriladi. Lokal modelni yuklash esa uzoq.
        if ($this->connection->isLocal() && $this->models !== []) {
            return null;
        }

        return $this->attempt(fn () => $this->chat(['model' => $model, 'messages' => [['role' => 'user', 'content' => 'Reply with the word OK.']]], $this->http(45)));
    }

    /** Xizmatdagi modellar ro'yxatini oladi. Muammo bo'lsa, uni aytadi. */
    public function loadModels(): ?string
    {
        return $this->attempt(function () {
            $list = $this->http(15)->get($this->connection->endpoint('models'));

            // Gemini noto'g'ri kalitga 400 qaytaradi.
            if (in_array($list->status(), [400, 401, 403], true)) {
                throw new ServiceFailure(401, "http_{$list->status()}");
            }

            $this->models = $this->names($list);
        });
    }

    private function attempt(Closure $request): ?string
    {
        try {
            $request();

            return null;
        } catch (ServiceFailure $e) {
            return match ($e->status) {
                401, 403 => __('panel.advisor.check_key'),
                402, 429 => __('panel.advisor.check_balance'),
                400, 404 => __('panel.advisor.check_model'),
                default => __('panel.advisor.check_failed', ['error' => $e->getMessage()]),
            };
        } catch (ConnectionException) {
            return __($this->connection->isLocal() ? 'panel.advisor.check_local' : 'panel.advisor.check_network');
        }
    }

    public function models(): array
    {
        return $this->models;
    }

    private function http(int $timeout): PendingRequest
    {
        return Http::acceptJson()
            ->when($this->connection->key, fn (PendingRequest $http, string $key) => $http->withToken($key))
            ->connectTimeout(10)
            ->timeout($timeout)
            // Kalit boshqa manzilga ketib qolmasin.
            ->withOptions(['allow_redirects' => false, 'read_timeout' => $timeout]);
    }

    /** @param  array<string, mixed>  $body */
    private function chat(array $body, PendingRequest $http): Response
    {
        $url = $this->connection->endpoint('chat/completions');
        $response = $http->post($url, $body);
        $plain = array_diff_key($body, array_flip(self::OPTIONAL));

        if (in_array($response->status(), [400, 422], true) && $plain !== $body) {
            $response = $http->post($url, $plain);
        }
        if (! $response->successful()) {
            throw new ServiceFailure($response->status(), "http_{$response->status()}");
        }

        return $response;
    }

    /** @return Generator<int, array<string, mixed>> */
    private function events(Response $response): Generator
    {
        $body = $response->toPsrResponse()->getBody();
        $left = '';

        while (! $body->eof()) {
            $part = $body->read(8192);
            if ($part === '' && ($body->getMetadata('timed_out') ?? false)) {
                throw new RuntimeException('timeout');
            }

            $lines = explode("\n", $left.$part);
            $left = array_pop($lines);
            // Oxirgi qatordan keyin yangi qator bo'lmasligi mumkin.
            if ($body->eof()) {
                $lines[] = $left;
            }

            foreach ($lines as $line) {
                $event = str_starts_with($line, 'data:') ? json_decode(trim(substr($line, 5)), true) : null;
                if (is_array($event)) {
                    yield $event;
                }
            }
        }
    }

    /** Ba'zi lokal modellar javobdan oldin o'ylaganini ham <think> ichida yozadi: u odamga ko'rsatilmaydi. */
    private function withoutThinking(string $text): string
    {
        if ($this->head === null) {
            return $text;
        }

        $this->head .= $text;
        $start = ltrim($this->head);

        if (str_starts_with('<think>', $start)) {
            return '';
        }
        if (str_starts_with($start, '<think>')) {
            $end = strpos($start, '</think>');
            if ($end === false) {
                return '';
            }
            $start = ltrim(substr($start, $end + 8));
        }
        // Boshidagi bo'sh qatorlar tushib qoladi: matn boshlanguncha kutiladi.
        $this->head = $start === '' ? '' : null;

        return $start;
    }

    /** @return list<string> */
    private function names(Response $list): array
    {
        $items = $list->successful() ? $list->json('data') : null;
        $names = array_filter(
            array_map(fn (mixed $item) => is_array($item) ? ($item['id'] ?? null) : null, is_array($items) ? $items : []),
            fn (mixed $name) => is_string($name) && $name !== '' && mb_strlen($name) <= 150,
        );

        return array_values(array_map(fn (string $name) => preg_replace('#^models/#', '', $name), $names));
    }

    public static function isForChat(string $model): bool
    {
        return ! preg_match(self::NOT_FOR_CHAT, $model);
    }

    /** Maslahatchi uchun yaraydiganlari. @param  list<string>  $models @return list<string> */
    public static function forSuggestions(array $models): array
    {
        return array_slice(array_values(array_filter($models, self::isForChat(...))), 0, self::MAX_MODELS);
    }
}
