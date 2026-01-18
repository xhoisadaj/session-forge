<?php

declare(strict_types=1);

namespace SessionForge\Retry;

use SessionForge\Contracts\RetryPolicy;

/**
 * Never retries — one attempt, then the error surfaces.
 */
final class NoRetry implements RetryPolicy
{
    public function nextDelayMs(int $attempt, \Throwable $error): ?int
    {
        return null;
    }
}
