<?php

declare(strict_types=1);

namespace SessionForge\Exception;

/**
 * The persistence layer (`SessionStore`) failed to read or write. Not retryable.
 */
final class SessionStoreException extends \RuntimeException implements SessionForgeException
{
}
