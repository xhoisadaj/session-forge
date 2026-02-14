<?php

declare(strict_types=1);

namespace SessionForge\Tests\Exception;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\Retryable;
use SessionForge\Exception\SessionForgeException;
use SessionForge\Exception\SessionStoreException;

final class SessionStoreExceptionTest extends TestCase
{
    public function testImplementsSessionForgeExceptionButNotRetryable(): void
    {
        $exception = new SessionStoreException('unable to write session file');

        self::assertInstanceOf(SessionForgeException::class, $exception);
        self::assertNotInstanceOf(Retryable::class, $exception);
        self::assertSame('unable to write session file', $exception->getMessage());
    }
}
