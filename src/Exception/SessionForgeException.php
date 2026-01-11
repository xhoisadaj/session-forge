<?php

declare(strict_types=1);

namespace SessionForge\Exception;

/**
 * Marks every throwable that originates from this library. Answers
 * "did this come from SessionForge?" — orthogonal to `Retryable`, which
 * answers "should a RetryPolicy try again?".
 */
interface SessionForgeException extends \Throwable
{
}
