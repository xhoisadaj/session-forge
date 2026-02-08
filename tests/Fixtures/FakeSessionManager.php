<?php

declare(strict_types=1);

namespace SessionForge\Tests\Fixtures;

use SessionForge\AuthState;
use SessionForge\Contracts\RetryPolicy;
use SessionForge\Contracts\SessionStore;
use SessionForge\Contracts\TwoFactorProvider;
use SessionForge\SessionManager;
use SessionForge\SessionState;

/**
 * A controllable SessionManager for tests: each hook consumes the next
 * queued value (or throws it, if a Throwable was queued), so a test can
 * script an exact sequence of hook outcomes without a real browser.
 */
final class FakeSessionManager extends SessionManager
{
    /** @var array<int, bool|\Throwable> */
    public array $checkSessionQueue = [];

    /** @var array<int, AuthState|\Throwable> */
    public array $detectAuthStateQueue = [];

    /** @var array<int, bool|\Throwable> */
    public array $authenticateQueue = [];

    /** @var array<int, SessionState> */
    public array $stateToSetOnAuthenticate = [];

    public int $checkSessionCalls = 0;
    public int $detectAuthStateCalls = 0;
    public int $authenticateCalls = 0;
    public int $releaseCalls = 0;
    public ?\Throwable $releaseThrows = null;

    /** @var list<int> */
    public array $sleptMs = [];

    public function __construct(
        string $key,
        SessionStore $store,
        RetryPolicy $retry,
        TwoFactorProvider $twoFactor,
    ) {
        parent::__construct($key, $store, $retry, $twoFactor);
    }

    public function getState(): ?SessionState
    {
        return $this->state;
    }

    public function release(): void
    {
        $this->releaseCalls++;

        if ($this->releaseThrows !== null) {
            throw $this->releaseThrows;
        }

        parent::release();
    }

    protected function checkSession(): bool
    {
        $this->checkSessionCalls++;

        return $this->consume($this->checkSessionQueue);
    }

    protected function authenticate(): bool
    {
        $this->authenticateCalls++;
        $result = $this->consume($this->authenticateQueue);

        if ($result === true && $this->stateToSetOnAuthenticate !== []) {
            $this->state = array_shift($this->stateToSetOnAuthenticate);
        }

        return $result;
    }

    protected function detectAuthState(): AuthState
    {
        $this->detectAuthStateCalls++;

        return $this->consume($this->detectAuthStateQueue);
    }

    protected function sleepMs(int $ms): void
    {
        $this->sleptMs[] = $ms;
    }

    /**
     * @template T of bool|AuthState
     * @param array<int, T|\Throwable> $queue
     * @return T
     */
    private function consume(array &$queue): bool|AuthState
    {
        if ($queue === []) {
            throw new \LogicException('FakeSessionManager: test queue exhausted.');
        }

        $value = array_shift($queue);

        if ($value instanceof \Throwable) {
            throw $value;
        }

        return $value;
    }
}
