<?php

declare(strict_types=1);

namespace SessionForge\Retry;

use SessionForge\Contracts\RetryPolicy;
use SessionForge\Exception\Retryable;

/**
 * Exponential backoff with optional jitter:
 * `delay = min(baseMs * 2^(attempt-1), maxMs)`, jitter randomizes within `[0.5, 1.5]`x.
 *
 * Retries when `$error instanceof Retryable` or `$alsoRetryIf` matches —
 * `$alsoRetryIf` only ever widens the retryable set, never replaces the
 * `Retryable` check.
 */
final class ExponentialBackoff implements RetryPolicy
{
    /** @var \Closure(\Throwable): bool|null */
    private readonly ?\Closure $alsoRetryIf;

    /**
     * @param \Closure(\Throwable): bool|null $alsoRetryIf Additive on top of the
     *        `Retryable` check — use to opt in a throwable you can't modify to
     *        implement it (e.g. a Chrome driver timeout).
     *
     * @throws \InvalidArgumentException if $baseMs < 1, $maxMs < $baseMs, or $maxAttempts < 1.
     */
    public function __construct(
        private readonly int $baseMs = 1000,
        private readonly int $maxMs = 30000,
        private readonly int $maxAttempts = 4,
        private readonly bool $jitter = true,
        ?\Closure $alsoRetryIf = null,
    ) {
        if ($this->baseMs < 1) {
            throw new \InvalidArgumentException('baseMs must be at least 1.');
        }

        if ($this->maxMs < $this->baseMs) {
            throw new \InvalidArgumentException('maxMs must be greater than or equal to baseMs.');
        }

        if ($this->maxAttempts < 1) {
            throw new \InvalidArgumentException('maxAttempts must be at least 1.');
        }

        $this->alsoRetryIf = $alsoRetryIf;
    }

    public function nextDelayMs(int $attempt, \Throwable $error): ?int
    {
        $isRetryable = $error instanceof Retryable
            || ($this->alsoRetryIf !== null && ($this->alsoRetryIf)($error));

        if (!$isRetryable) {
            return null;
        }

        if ($attempt >= $this->maxAttempts) {
            return null;
        }

        $delay = min($this->baseMs * 2 ** ($attempt - 1), $this->maxMs);

        if (!$this->jitter) {
            return (int) $delay;
        }

        $jitterFactor = 0.5 + (mt_rand(0, 1000) / 1000);

        return (int) round($delay * $jitterFactor);
    }
}
