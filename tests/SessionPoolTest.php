<?php

declare(strict_types=1);

namespace SessionForge\Tests;

use PHPUnit\Framework\TestCase;
use SessionForge\AuthState;
use SessionForge\Exception\AuthenticationException;
use SessionForge\Retry\NoRetry;
use SessionForge\SessionPool;
use SessionForge\Store\InMemoryStore;
use SessionForge\Tests\Fixtures\FakeSessionManager;
use SessionForge\Tests\Fixtures\ThrowingRetryPolicy;
use SessionForge\TwoFactor\NullProvider;

final class SessionPoolTest extends TestCase
{
    public function testGetBuildsAndEnsuresAFreshManagerForANewKey(): void
    {
        $store = new InMemoryStore();
        $factory = function (string $key) use ($store): FakeSessionManager {
            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            $manager->checkSessionQueue = [true];

            return $manager;
        };
        $pool = new SessionPool($factory);

        /** @var FakeSessionManager $manager */
        $manager = $pool->get('account-42');

        self::assertSame(1, $manager->checkSessionCalls);
    }

    public function testGetReturnsTheMemoizedManagerWithoutRebuildingWhenStillHealthy(): void
    {
        $store = new InMemoryStore();
        $buildCount = 0;
        $factory = function (string $key) use ($store, &$buildCount): FakeSessionManager {
            $buildCount++;
            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            $manager->checkSessionQueue = [true, true];

            return $manager;
        };
        $pool = new SessionPool($factory);

        /** @var FakeSessionManager $first */
        $first = $pool->get('account-42');
        $second = $pool->get('account-42');

        self::assertSame($first, $second);
        self::assertSame(1, $buildCount);
        self::assertSame(2, $first->checkSessionCalls);
    }

    public function testGetRebuildsWhenTheMemoizedManagerFailsToRevalidate(): void
    {
        $store = new InMemoryStore();
        $buildCount = 0;
        $factory = function (string $key) use ($store, &$buildCount): FakeSessionManager {
            $buildCount++;
            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            // Only one queued result: the second ensure() (revalidation) call
            // exhausts the queue, simulating a session that went stale.
            $manager->checkSessionQueue = [true];

            return $manager;
        };
        $pool = new SessionPool($factory);

        /** @var FakeSessionManager $first */
        $first = $pool->get('account-42');
        $second = $pool->get('account-42');

        self::assertNotSame($first, $second);
        self::assertSame(2, $buildCount);
        self::assertSame(1, $first->releaseCalls);
    }

    public function testGetPropagatesTheErrorWhenBothTheOriginalAndTheRebuiltManagerFail(): void
    {
        $store = new InMemoryStore();
        $factory = function (string $key) use ($store): FakeSessionManager {
            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            $manager->checkSessionQueue = [false];
            $manager->detectAuthStateQueue = [AuthState::Unauthenticated];
            $manager->authenticateQueue = [new AuthenticationException('bad credentials')];

            return $manager;
        };
        $pool = new SessionPool($factory);

        $this->expectException(AuthenticationException::class);
        $pool->get('account-42');
    }

    public function testGetTearsDownAndRebuildsWhenTheMemoizedManagersEnsureThrows(): void
    {
        $store = new InMemoryStore();
        $buildCount = 0;
        $factory = function (string $key) use ($store, &$buildCount): FakeSessionManager {
            $buildCount++;

            if ($buildCount === 1) {
                // First build: succeeds once, then its *second* ensure()
                // (the revalidation call) throws raw out of ensure() itself,
                // via a RetryPolicy that explodes instead of returning null.
                $manager = new FakeSessionManager($key, $store, new ThrowingRetryPolicy(), new NullProvider());
                $manager->checkSessionQueue = [true, false];
                $manager->detectAuthStateQueue = [AuthState::Unknown];

                return $manager;
            }

            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            $manager->checkSessionQueue = [true];

            return $manager;
        };
        $pool = new SessionPool($factory);

        /** @var FakeSessionManager $first */
        $first = $pool->get('account-42');
        $second = $pool->get('account-42');

        self::assertNotSame($first, $second);
        self::assertSame(2, $buildCount);
        self::assertSame(1, $first->releaseCalls);
    }

    public function testGetReleasesTheFirstBuildManagerBeforeSurfacingAThrownEnsureFailure(): void
    {
        $store = new InMemoryStore();
        /** @var list<FakeSessionManager> $built */
        $built = [];
        $factory = function (string $key) use ($store, &$built): FakeSessionManager {
            $manager = new FakeSessionManager($key, $store, new ThrowingRetryPolicy(), new NullProvider());
            $manager->checkSessionQueue = [false];
            $manager->detectAuthStateQueue = [AuthState::Unknown];
            $built[] = $manager;

            return $manager;
        };
        $pool = new SessionPool($factory);

        try {
            $pool->get('account-42');
            self::fail('Expected an exception to be thrown.');
        } catch (\RuntimeException $e) {
            // Expected — both the first build and its rebuilt replacement fail.
        }

        self::assertCount(2, $built);
        self::assertSame(1, $built[0]->releaseCalls);
        self::assertSame(1, $built[1]->releaseCalls);
    }

    public function testReleaseCallsReleaseAndDropsFromTheMap(): void
    {
        $store = new InMemoryStore();
        $buildCount = 0;
        $factory = function (string $key) use ($store, &$buildCount): FakeSessionManager {
            $buildCount++;
            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            $manager->checkSessionQueue = [true, true];

            return $manager;
        };
        $pool = new SessionPool($factory);

        /** @var FakeSessionManager $first */
        $first = $pool->get('account-42');
        $pool->release('account-42');

        self::assertSame(1, $first->releaseCalls);

        $second = $pool->get('account-42');

        self::assertNotSame($first, $second);
        self::assertSame(2, $buildCount);
    }

    public function testReleaseIsANoOpForAnUnknownKey(): void
    {
        $pool = new SessionPool(static fn (string $key) => throw new \LogicException('should not be called'));

        $pool->release('never-fetched');

        $this->expectNotToPerformAssertions();
    }

    public function testCloseAllCallsReleaseOnEveryHeldManager(): void
    {
        $store = new InMemoryStore();
        $factory = function (string $key) use ($store): FakeSessionManager {
            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            $manager->checkSessionQueue = [true];

            return $manager;
        };
        $pool = new SessionPool($factory);

        /** @var FakeSessionManager $a */
        $a = $pool->get('account-a');
        /** @var FakeSessionManager $b */
        $b = $pool->get('account-b');

        $pool->closeAll();

        self::assertSame(1, $a->releaseCalls);
        self::assertSame(1, $b->releaseCalls);
    }

    public function testCloseAllReleasesAllManagersEvenIfOneThrowsAndEmptiesTheMap(): void
    {
        $store = new InMemoryStore();
        $buildCount = 0;
        $factory = function (string $key) use ($store, &$buildCount): FakeSessionManager {
            $buildCount++;
            $manager = new FakeSessionManager($key, $store, new NoRetry(), new NullProvider());
            $manager->checkSessionQueue = [true];

            return $manager;
        };
        $pool = new SessionPool($factory);

        /** @var FakeSessionManager $a */
        $a = $pool->get('account-a');
        /** @var FakeSessionManager $b */
        $b = $pool->get('account-b');
        /** @var FakeSessionManager $c */
        $c = $pool->get('account-c');

        self::assertSame(3, $buildCount);

        $b->releaseThrows = new \RuntimeException('close failed');

        $pool->closeAll();

        self::assertSame(1, $a->releaseCalls);
        self::assertSame(1, $b->releaseCalls);
        self::assertSame(1, $c->releaseCalls);

        // The map must be empty afterward — proven indirectly: a further
        // get() for any of these keys must rebuild rather than reuse.
        $pool->get('account-a');
        self::assertSame(4, $buildCount);
    }
}
