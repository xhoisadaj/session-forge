<?php

declare(strict_types=1);

namespace SessionForge;

use SessionForge\Contracts\RetryPolicy;
use SessionForge\Contracts\SessionStore;
use SessionForge\Contracts\TwoFactorProvider;
use SessionForge\Exception\AuthenticationException;
use SessionForge\Exception\TransientException;

/**
 * The template-method core. Consumers extend this and implement exactly
 * three hooks: `checkSession()`, `authenticate()`, `detectAuthState()`.
 * Persistence and retry are owned here — hooks read/write `$this->state`
 * but never touch `$this->store` directly.
 */
abstract class SessionManager
{
    protected ?SessionState $state = null;

    public function __construct(
        protected readonly string $key,
        protected readonly SessionStore $store,
        protected readonly RetryPolicy $retry,
        protected readonly TwoFactorProvider $twoFactor,
    ) {
    }

    /**
     * Ensure an authenticated session is available.
     */
    final public function ensure(): AuthResult
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                $this->connect();

                if ($this->checkSession()) {
                    $this->persist();

                    return AuthResult::ok(AuthState::Authenticated, $attempt);
                }

                $authState = $this->detectAuthState();

                if ($authState === AuthState::Unknown) {
                    throw new TransientException(sprintf(
                        'Unable to determine auth state for key "%s".',
                        $this->key,
                    ));
                }

                if ($authState === AuthState::Authenticated) {
                    $this->persist();

                    return AuthResult::ok($authState, $attempt);
                }

                // AuthState::Expired or AuthState::Unauthenticated.
                if (!$this->authenticate()) {
                    throw new AuthenticationException(sprintf(
                        'Authentication failed for key "%s".',
                        $this->key,
                    ));
                }

                if ($this->state === null || $this->state->cookies === []) {
                    throw new AuthenticationException(sprintf(
                        'authenticate() reported success but no session cookies were captured for key "%s" '
                        . '— did your authenticate() implementation set $this->state?',
                        $this->key,
                    ));
                }

                $this->persist();

                return AuthResult::ok(AuthState::Authenticated, $attempt);
            } catch (\Throwable $e) {
                $delayMs = $this->retry->nextDelayMs($attempt, $e);

                if ($delayMs === null) {
                    return AuthResult::failed($e, $attempt);
                }

                $this->sleepMs($delayMs);
            }
        }
    }

    /**
     * Cleanly detach. Does NOT clear persisted state — a no-op extension
     * point for subclasses that own their own driver/browser resources.
     */
    public function release(): void
    {
    }

    /**
     * Loads any persisted `SessionState` for this key into `$this->state`.
     * Override to layer in extra setup; call `parent::connect()` to keep the load.
     */
    protected function connect(): void
    {
        $this->state = $this->store->load($this->key);
    }

    /**
     * Sleeps for the given duration; overridable so tests can skip real delays.
     */
    protected function sleepMs(int $ms): void
    {
        if ($ms <= 0) {
            return;
        }

        $seconds = intdiv($ms, 1000);
        $remainderMs = $ms % 1000;

        if ($seconds > 0) {
            sleep($seconds);
        }

        if ($remainderMs > 0) {
            usleep($remainderMs * 1000);
        }
    }

    // --- the three hooks a consumer implements ---

    /** Cheap liveness probe on an assumed-existing session. */
    abstract protected function checkSession(): bool;

    /** Full login flow. May call $this->twoFactor->getCode(...). */
    abstract protected function authenticate(): bool;

    /** Authoritative state read. MUST return Unknown when it cannot tell. */
    abstract protected function detectAuthState(): AuthState;

    private function persist(): void
    {
        $now = new \DateTimeImmutable();
        $state = ($this->state ?? new SessionState(cookies: [], createdAt: $now))->withLastUsedAt($now);

        $this->state = $state;
        $this->store->save($this->key, $state);
    }
}
