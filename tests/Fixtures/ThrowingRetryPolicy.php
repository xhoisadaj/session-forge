<?php

declare(strict_types=1);

namespace SessionForge\Tests\Fixtures;

use SessionForge\Contracts\RetryPolicy;

/**
 * A RetryPolicy that always throws instead of returning a delay decision —
 * simulates a buggy consumer-supplied RetryPolicy, one legitimate way
 * SessionManager::ensure() can throw rather than return AuthResult::failed().
 */
final class ThrowingRetryPolicy implements RetryPolicy
{
    public function nextDelayMs(int $attempt, \Throwable $error): ?int
    {
        throw new \RuntimeException('retry policy exploded: ' . $error->getMessage());
    }
}
