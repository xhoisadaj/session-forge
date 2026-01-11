<?php

declare(strict_types=1);

namespace SessionForge\Exception;

/**
 * Marks a throwable as eligible for a `RetryPolicy` to retry. Deliberately
 * independent of `SessionForgeException` — a consumer's own exception, or a
 * third-party one, can implement this without touching the library hierarchy.
 */
interface Retryable extends \Throwable
{
}
