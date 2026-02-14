<?php

declare(strict_types=1);

namespace SessionForge\Tests\Exception;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\AuthenticationException;
use SessionForge\Exception\Retryable;
use SessionForge\Exception\SessionForgeException;

final class AuthenticationExceptionTest extends TestCase
{
    public function testImplementsSessionForgeExceptionButNotRetryable(): void
    {
        $exception = new AuthenticationException('invalid credentials');

        self::assertInstanceOf(SessionForgeException::class, $exception);
        self::assertNotInstanceOf(Retryable::class, $exception);
        self::assertSame('invalid credentials', $exception->getMessage());
    }
}
