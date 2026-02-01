<?php

declare(strict_types=1);

namespace SessionForge\Exception;

/**
 * A 2FA code was unavailable or rejected. Not retryable.
 */
final class TwoFactorException extends \RuntimeException implements SessionForgeException
{
}
