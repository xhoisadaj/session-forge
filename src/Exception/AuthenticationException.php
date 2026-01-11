<?php

declare(strict_types=1);

namespace SessionForge\Exception;

/**
 * The login flow genuinely failed — bad credentials, locked account, etc.
 * Not retryable: a wrong password will not become right on the next attempt.
 */
final class AuthenticationException extends \RuntimeException implements SessionForgeException
{
}
