<?php

declare(strict_types=1);

namespace SessionForge\Retry;

use SessionForge\Contracts\RetryPolicy;
use SessionForge\Exception\Retryable;

/**
 * Exponential backoff: `delay = min(baseMs * 2^(attempt-1), maxMs)`.
 * Retries only when `$error instanceof Retryable`.
 */
final class ExponentialBackoff implements RetryPolicy
{
    /**
     * @throws \InvalidArgumentException if $baseMs < 1, $maxMs < $baseMs, or $maxAttempts < 1.
     */
    public function __construct(
        private readonly int $baseMs = 1000,
        private readonly int $maxMs = 30000,
        private readonly int $maxAttempts = 4,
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
    }

    public function nextDelayMs(int $attempt, \Throwable $error): ?int
    {
        if (!$error instanceof Retryable) {
            return null;
        }

        if ($attempt >= $this->maxAttempts) {
            return null;
        }

        return (int) min($this->baseMs * 2 ** ($attempt - 1), $this->maxMs);
    }
}
