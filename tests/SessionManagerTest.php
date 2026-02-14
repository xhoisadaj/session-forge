<?php

declare(strict_types=1);

namespace SessionForge\Tests;

use PHPUnit\Framework\TestCase;
use SessionForge\AuthState;
use SessionForge\Contracts\SessionStore;
use SessionForge\Exception\AuthenticationException;
use SessionForge\Exception\SessionStoreException;
use SessionForge\Exception\TransientException;
use SessionForge\Retry\ExponentialBackoff;
use SessionForge\Retry\NoRetry;
use SessionForge\SessionState;
use SessionForge\Store\InMemoryStore;
use SessionForge\Tests\Fixtures\FakeSessionManager;
use SessionForge\TwoFactor\NullProvider;

final class SessionManagerTest extends TestCase
{
    public function testEnsureReturnsAuthenticatedViaCheckSessionFastPath(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [true];

        $result = $manager->ensure();

        self::assertTrue($result->success);
        self::assertSame(AuthState::Authenticated, $result->finalState);
        self::assertSame(1, $result->attempts);
        self::assertSame(1, $manager->checkSessionCalls);
        self::assertSame(0, $manager->detectAuthStateCalls);
        self::assertSame(0, $manager->authenticateCalls);
    }

    public function testEnsureReturnsAuthenticatedViaDetectAuthStateWhenCheckSessionFails(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [false];
        $manager->detectAuthStateQueue = [AuthState::Authenticated];

        $result = $manager->ensure();

        self::assertTrue($result->success);
        self::assertSame(AuthState::Authenticated, $result->finalState);
        self::assertSame(1, $manager->detectAuthStateCalls);
        self::assertSame(0, $manager->authenticateCalls);
    }

    public function testEnsureAuthenticatesWhenExpired(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [false];
        $manager->detectAuthStateQueue = [AuthState::Expired];
        $manager->authenticateQueue = [true];
        $manager->stateToSetOnAuthenticate = [
            new SessionState(cookies: [['name' => 'sid', 'value' => 'fresh']]),
        ];

        $result = $manager->ensure();

        self::assertTrue($result->success);
        self::assertSame(AuthState::Authenticated, $result->finalState);
        self::assertSame(1, $manager->authenticateCalls);
    }

    public function testEnsureAuthenticatesWhenUnauthenticated(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [false];
        $manager->detectAuthStateQueue = [AuthState::Unauthenticated];
        $manager->authenticateQueue = [true];
        $manager->stateToSetOnAuthenticate = [
            new SessionState(cookies: [['name' => 'sid', 'value' => 'fresh']]),
        ];

        $result = $manager->ensure();

        self::assertTrue($result->success);
        self::assertSame(AuthState::Authenticated, $result->finalState);
        self::assertSame(1, $manager->authenticateCalls);
    }

    public function testEnsureRetriesOnUnknownThenSucceeds(): void
    {
        $store = new InMemoryStore();
        $retry = new ExponentialBackoff(baseMs: 1, maxMs: 1, maxAttempts: 5, jitter: false);
        $manager = new FakeSessionManager('account-42', $store, $retry, new NullProvider());
        $manager->checkSessionQueue = [false, false];
        $manager->detectAuthStateQueue = [AuthState::Unknown, AuthState::Authenticated];

        $result = $manager->ensure();

        self::assertTrue($result->success);
        self::assertSame(2, $result->attempts);
        self::assertSame([1], $manager->sleptMs);
    }

    public function testEnsureExhaustsRetriesOnRepeatedUnknown(): void
    {
        $store = new InMemoryStore();
        $retry = new ExponentialBackoff(baseMs: 1, maxMs: 1, maxAttempts: 3, jitter: false);
        $manager = new FakeSessionManager('account-42', $store, $retry, new NullProvider());
        $manager->checkSessionQueue = [false, false, false];
        $manager->detectAuthStateQueue = [AuthState::Unknown, AuthState::Unknown, AuthState::Unknown];

        $result = $manager->ensure();

        self::assertFalse($result->success);
        self::assertSame(AuthState::Unknown, $result->finalState);
        self::assertSame(3, $result->attempts);
        self::assertInstanceOf(TransientException::class, $result->error);
    }

    public function testEnsureFailsImmediatelyOnAuthenticationExceptionWithoutConsumingRetries(): void
    {
        $store = new InMemoryStore();
        $retry = new ExponentialBackoff(baseMs: 1, maxMs: 1, maxAttempts: 5, jitter: false);
        $manager = new FakeSessionManager('account-42', $store, $retry, new NullProvider());
        $manager->checkSessionQueue = [false];
        $manager->detectAuthStateQueue = [AuthState::Expired];
        $manager->authenticateQueue = [false];

        $result = $manager->ensure();

        self::assertFalse($result->success);
        self::assertSame(1, $result->attempts);
        self::assertInstanceOf(AuthenticationException::class, $result->error);
        self::assertSame([], $manager->sleptMs);
    }

    public function testCheckSessionThrowingIsRetriedThenSucceeds(): void
    {
        $store = new InMemoryStore();
        $retry = new ExponentialBackoff(baseMs: 1, maxMs: 1, maxAttempts: 3, jitter: false);
        $manager = new FakeSessionManager('account-42', $store, $retry, new NullProvider());
        $manager->checkSessionQueue = [new TransientException('network blip'), true];

        $result = $manager->ensure();

        self::assertTrue($result->success);
        self::assertSame(2, $result->attempts);
    }

    public function testEnsurePersistsTouchedLastUsedAtOnCheckSessionFastPathAndPreservesExistingCookies(): void
    {
        $store = new InMemoryStore();
        $createdAt = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $store->save('account-42', new SessionState(
            cookies: [['name' => 'sid', 'value' => 'abc']],
            metadata: ['tenant' => 'acme'],
            createdAt: $createdAt,
        ));

        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [true];

        $result = $manager->ensure();

        self::assertTrue($result->success);

        $saved = $store->load('account-42');
        self::assertNotNull($saved);
        self::assertSame([['name' => 'sid', 'value' => 'abc']], $saved->cookies);
        self::assertSame(['tenant' => 'acme'], $saved->metadata);
        self::assertSame($createdAt->format(\DateTimeInterface::ATOM), $saved->createdAt?->format(\DateTimeInterface::ATOM));
        self::assertNotNull($saved->lastUsedAt);
    }

    public function testEnsurePersistsFreshCookiesSetByAuthenticate(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [false];
        $manager->detectAuthStateQueue = [AuthState::Unauthenticated];
        $manager->authenticateQueue = [true];
        $manager->stateToSetOnAuthenticate = [
            new SessionState(cookies: [['name' => 'sid', 'value' => 'fresh']]),
        ];

        $result = $manager->ensure();

        self::assertTrue($result->success);

        $saved = $store->load('account-42');
        self::assertNotNull($saved);
        self::assertSame([['name' => 'sid', 'value' => 'fresh']], $saved->cookies);
        self::assertNotNull($saved->lastUsedAt);
    }

    public function testEnsureFailsInsteadOfPersistingWhenAuthenticateSucceedsWithoutCapturingState(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [false];
        $manager->detectAuthStateQueue = [AuthState::Unauthenticated];
        $manager->authenticateQueue = [true];
        // No stateToSetOnAuthenticate queued: authenticate() reports success
        // but $this->state stays null — the exact bug this guards against.

        $result = $manager->ensure();

        self::assertFalse($result->success);
        self::assertInstanceOf(AuthenticationException::class, $result->error);
        self::assertFalse($store->has('account-42'));
    }

    public function testEnsureFailsInsteadOfPersistingWhenAuthenticateSucceedsWithEmptyCookies(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [false];
        $manager->detectAuthStateQueue = [AuthState::Unauthenticated];
        $manager->authenticateQueue = [true];
        $manager->stateToSetOnAuthenticate = [
            new SessionState(cookies: []),
        ];

        $result = $manager->ensure();

        self::assertFalse($result->success);
        self::assertInstanceOf(AuthenticationException::class, $result->error);
        self::assertFalse($store->has('account-42'));
    }

    public function testEnsurePersistsEmptyPlaceholderWhenNoStateIsEverSet(): void
    {
        $store = new InMemoryStore();
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());
        $manager->checkSessionQueue = [true];

        $manager->ensure();

        $saved = $store->load('account-42');
        self::assertNotNull($saved);
        self::assertSame([], $saved->cookies);
        self::assertNotNull($saved->createdAt);
        self::assertNotNull($saved->lastUsedAt);
    }

    public function testReleaseIsANoOpAndDoesNotClearPersistedState(): void
    {
        $store = new InMemoryStore();
        $store->save('account-42', new SessionState(cookies: [['name' => 'sid']]));
        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());

        $manager->release();

        self::assertTrue($store->has('account-42'));
        self::assertSame([['name' => 'sid']], $store->load('account-42')?->cookies);
    }

    public function testEnsureReturnsFailedResultWhenStoreLoadThrowsInsteadOfLettingItEscape(): void
    {
        $store = new class () implements SessionStore {
            public function load(string $key): ?SessionState
            {
                throw new SessionStoreException('corrupt session file');
            }

            public function save(string $key, SessionState $state): void
            {
            }

            public function has(string $key): bool
            {
                return false;
            }

            public function clear(string $key): void
            {
            }
        };

        $manager = new FakeSessionManager('account-42', $store, new NoRetry(), new NullProvider());

        $result = $manager->ensure();

        self::assertFalse($result->success);
        self::assertInstanceOf(SessionStoreException::class, $result->error);
        self::assertSame(0, $manager->checkSessionCalls);
    }
}
