<?php

declare(strict_types=1);

namespace SessionForge\Tests\Exception;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\Retryable;
use SessionForge\Exception\SessionForgeException;

final class RetryableTest extends TestCase
{
    public function testConsumerExceptionCanImplementRetryableWithoutTheLibraryHierarchy(): void
    {
        $exception = new class ('rate limited') extends \RuntimeException implements Retryable {
        };

        self::assertInstanceOf(Retryable::class, $exception);
        self::assertNotInstanceOf(SessionForgeException::class, $exception);
    }
}
