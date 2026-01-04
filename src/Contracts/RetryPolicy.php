<?php

declare(strict_types=1);

namespace SessionForge\Contracts;

/**
 * Decides whether and how long to wait before retrying a failed attempt.
 */
interface RetryPolicy
{
    /**
     * Given the attempt number (1-based) and the error that occurred,
     * return the delay in milliseconds before the next attempt,
     * or null to stop retrying and surface the error.
     */
    public function nextDelayMs(int $attempt, \Throwable $error): ?int;
}
