<?php

declare(strict_types=1);

namespace SessionForge\Tests\Exception;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\Retryable;
use SessionForge\Exception\SessionForgeException;
use SessionForge\Exception\TwoFactorException;

final class TwoFactorExceptionTest extends TestCase
{
    public function testImplementsSessionForgeExceptionButNotRetryable(): void
    {
        $exception = new TwoFactorException('2FA code rejected');

        self::assertInstanceOf(SessionForgeException::class, $exception);
        self::assertNotInstanceOf(Retryable::class, $exception);
        self::assertSame('2FA code rejected', $exception->getMessage());
    }
}
