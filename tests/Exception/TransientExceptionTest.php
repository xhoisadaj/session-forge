<?php

declare(strict_types=1);

namespace SessionForge\Tests\Exception;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\Retryable;
use SessionForge\Exception\SessionForgeException;
use SessionForge\Exception\TransientException;

final class TransientExceptionTest extends TestCase
{
    public function testImplementsSessionForgeExceptionAndRetryable(): void
    {
        $exception = new TransientException('connection timed out');

        self::assertInstanceOf(SessionForgeException::class, $exception);
        self::assertInstanceOf(Retryable::class, $exception);
        self::assertSame('connection timed out', $exception->getMessage());
    }
}
