<?php

declare(strict_types=1);

namespace SessionForge\Contracts;

use SessionForge\SessionState;

/**
 * Persists and retrieves `SessionState` by key. One key = one account/tenant.
 * The library never invents keys; the consumer supplies them.
 */
interface SessionStore
{
    /**
     * @return SessionState|null null if nothing is stored for this key.
     *
     * @throws \SessionForge\Exception\SessionStoreException if the store cannot be read.
     */
    public function load(string $key): ?SessionState;

    /**
     * @throws \SessionForge\Exception\SessionStoreException if the store cannot be written.
     */
    public function save(string $key, SessionState $state): void;

    /**
     * @throws \SessionForge\Exception\SessionStoreException if the store cannot be read.
     */
    public function has(string $key): bool;

    /**
     * @throws \SessionForge\Exception\SessionStoreException if the store cannot be written.
     */
    public function clear(string $key): void;
}
