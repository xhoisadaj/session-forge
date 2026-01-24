<?php

declare(strict_types=1);

namespace SessionForge\Store;

use SessionForge\Contracts\SessionStore;
use SessionForge\SessionState;

/**
 * Array-backed `SessionStore` with no persistence. For tests and ephemeral runs.
 */
final class InMemoryStore implements SessionStore
{
    /** @var array<string, SessionState> */
    private array $sessions = [];

    public function load(string $key): ?SessionState
    {
        return $this->sessions[$key] ?? null;
    }

    public function save(string $key, SessionState $state): void
    {
        $this->sessions[$key] = $state;
    }

    public function has(string $key): bool
    {
        return isset($this->sessions[$key]);
    }

    public function clear(string $key): void
    {
        unset($this->sessions[$key]);
    }
}
