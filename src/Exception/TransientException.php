<?php

declare(strict_types=1);

namespace SessionForge\Exception;

/**
 * A transient failure — network blip, timeout, Chrome crash, or
 * `AuthState::Unknown`. Retryable by default.
 */
final class TransientException extends \RuntimeException implements SessionForgeException, Retryable
{
}
