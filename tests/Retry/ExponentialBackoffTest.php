<?php

declare(strict_types=1);

namespace SessionForge\Tests\Retry;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\AuthenticationException;
use SessionForge\Exception\TransientException;
use SessionForge\Retry\ExponentialBackoff;

final class ExponentialBackoffTest extends TestCase
{
    public function testRetriesRetryableExceptionByDefault(): void
    {
        $policy = new ExponentialBackoff(baseMs: 1000, jitter: false);

        self::assertSame(1000, $policy->nextDelayMs(1, new TransientException('timeout')));
    }

    public function testDoesNotRetryNonRetryableExceptionByDefault(): void
    {
        $policy = new ExponentialBackoff();

        self::assertNull($policy->nextDelayMs(1, new AuthenticationException('bad credentials')));
    }

    public function testStopsAfterMaxAttemptsReached(): void
    {
        $policy = new ExponentialBackoff(maxAttempts: 4, jitter: false);
        $error = new TransientException('timeout');

        self::assertNotNull($policy->nextDelayMs(3, $error));
        self::assertNull($policy->nextDelayMs(4, $error));
        self::assertNull($policy->nextDelayMs(5, $error));
    }

    public function testDelayGrowsExponentiallyAndCapsAtMaxMs(): void
    {
        $policy = new ExponentialBackoff(baseMs: 1000, maxMs: 5000, maxAttempts: 10, jitter: false);
        $error = new TransientException('timeout');

        self::assertSame(1000, $policy->nextDelayMs(1, $error));
        self::assertSame(2000, $policy->nextDelayMs(2, $error));
        self::assertSame(4000, $policy->nextDelayMs(3, $error));
        self::assertSame(5000, $policy->nextDelayMs(4, $error));
        self::assertSame(5000, $policy->nextDelayMs(5, $error));
    }

    public function testJitterAppliesFactorWithinExpectedRange(): void
    {
        $policy = new ExponentialBackoff(baseMs: 1000, maxMs: 30000, maxAttempts: 100, jitter: true);
        $error = new TransientException('timeout');

        for ($i = 0; $i < 50; $i++) {
            $delay = $policy->nextDelayMs(1, $error);

            self::assertNotNull($delay);
            self::assertGreaterThanOrEqual(500, $delay);
            self::assertLessThanOrEqual(1500, $delay);
        }
    }

    public function testAlsoRetryIfPredicateCanOptInAThrowableThatIsNotRetryable(): void
    {
        $policy = new ExponentialBackoff(
            baseMs: 1000,
            jitter: false,
            alsoRetryIf: static fn (\Throwable $e): bool => $e instanceof \RuntimeException,
        );

        self::assertSame(1000, $policy->nextDelayMs(1, new \RuntimeException('chrome driver timeout')));
    }

    public function testAlsoRetryIfIsAdditiveAndCannotDisableTheDefaultRetryableCheck(): void
    {
        $policy = new ExponentialBackoff(
            baseMs: 1000,
            jitter: false,
            alsoRetryIf: static fn (\Throwable $e): bool => false,
        );

        self::assertSame(1000, $policy->nextDelayMs(1, new TransientException('timeout')));
    }

    public function testConstructorRejectsBaseMsLessThanOne(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ExponentialBackoff(baseMs: 0);
    }

    public function testConstructorRejectsMaxMsLessThanBaseMs(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ExponentialBackoff(baseMs: 1000, maxMs: 999);
    }

    public function testConstructorRejectsMaxAttemptsLessThanOne(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ExponentialBackoff(maxAttempts: 0);
    }
}
