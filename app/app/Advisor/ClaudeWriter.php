<?php

namespace App\Advisor;

use Anthropic\Beta\Messages\BetaRawContentBlockDeltaEvent;
use Anthropic\Beta\Messages\BetaTextDelta;
use Anthropic\Core\Exceptions\APIStatusException;
use Anthropic\Lib\Streaming\MessageAccumulator;
use App\Enums\AdvisorModel;
use Generator;
use RuntimeException;
use Throwable;

final class ClaudeWriter implements Writer
{
    private const MAX_TOKENS = 3000;

    private MessageAccumulator $accumulator;

    private AdvisorModel $model;

    public function __construct(private readonly ClientFactory $clients, private readonly Connection $connection)
    {
        $this->accumulator = MessageAccumulator::forBetaMessages();
        $this->model = AdvisorModel::tryFrom((string) $connection->model) ?? AdvisorModel::Sonnet;
    }

    public function write(array $system, array $messages): Generator
    {
        try {
            $stream = $this->clients->make((string) $this->connection->key)->beta->messages->createStream(
                maxTokens: self::MAX_TOKENS,
                messages: $messages,
                model: $this->model->value,
                // Birinchi qism hammaga bir xil: u Anthropic keshidan o'qiladi va arzonroq tushadi.
                system: array_map(fn (string $text) => ['type' => 'text', 'text' => $text, 'cacheControl' => ['type' => 'ephemeral']], $system),
                outputConfig: ['effort' => 'low'],
                fallbacks: $this->model->hasFallback() ? 'default' : null,
                betas: $this->model->hasFallback() ? ['server-side-fallback-2026-07-01'] : null,
            );

            foreach ($stream as $event) {
                $this->accumulator->accumulate($event);
                if ($event instanceof BetaRawContentBlockDeltaEvent && $event->delta instanceof BetaTextDelta) {
                    yield $event->delta->text;
                }
            }
        } catch (APIStatusException $e) {
            throw new ServiceFailure((int) $e->status, $e->getType() ?? "http_{$e->status}");
        }

        if (! $this->accumulator->isComplete()) {
            throw new RuntimeException('incomplete');
        }
    }

    public function isRefused(): bool
    {
        return $this->accumulator->message()->stopReason === 'refusal';
    }

    public function spent(): array
    {
        try {
            $usage = $this->accumulator->message()->usage;
        } catch (Throwable) {
            return [];
        }

        $numbers = fn (object $part) => [
            $part->inputTokens,
            $part->outputTokens,
            (int) $part->cacheCreationInputTokens,
            (int) $part->cacheReadInputTokens,
        ];
        $attempts = $usage->iterations ?? [];
        $isFallback = array_any($attempts, fn (object $attempt) => $attempt->type === 'fallback_message');
        [$input, $output, $write, $read] = $numbers($usage);

        return [
            'input_tokens' => $input + $write + $read,
            'output_tokens' => $output,
            'cost' => $isFallback
                ? array_sum(array_map(fn (object $attempt) => AdvisorModel::fallbackCost(...$numbers($attempt)), $attempts))
                : $this->model->cost($input, $output, $write, $read),
        ];
    }

    /** Model haqida so'raydi: bu so'rov bepul. */
    public function problem(): ?string
    {
        try {
            $this->clients->make((string) $this->connection->key)->models->retrieve($this->model->value);

            return null;
        } catch (APIStatusException $e) {
            return match ($e->status) {
                401 => __('panel.advisor.check_key'),
                403, 404 => __('panel.advisor.check_model'),
                default => __('panel.advisor.check_failed', ['error' => $e->getType() ?? $e->status]),
            };
        } catch (Throwable) {
            return __('panel.advisor.check_network');
        }
    }

    public function models(): array
    {
        return [];
    }
}
