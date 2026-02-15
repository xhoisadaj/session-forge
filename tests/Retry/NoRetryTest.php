<?php

declare(strict_types=1);

namespace SessionForge\Tests\Retry;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\TransientException;
use SessionForge\Retry\NoRetry;

final class NoRetryTest extends TestCase
{
    public function testAlwaysReturnsNullRegardlessOfAttemptOrError(): void
    {
        $policy = new NoRetry();

        self::assertNull($policy->nextDelayMs(1, new TransientException('timeout')));
        self::assertNull($policy->nextDelayMs(5, new \RuntimeException('anything')));
    }
}
