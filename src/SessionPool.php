<?php

declare(strict_types=1);

namespace SessionForge;

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Keyed manager cache for long-running workers that keep sessions warm
 * across many jobs. Single-process only (v0.1) — an in-memory map of
 * key => SessionManager.
 *
 * Holds no Browser reference and knows nothing of chrome-php/chrome — it
 * only calls SessionManager's own ensure()/release(); closing the browser
 * is the consumer's release() override, not this class's job.
 */
final class SessionPool
{
    /** @var array<string, SessionManager> */
    private array $managers = [];

    /**
     * @param \Closure(string): SessionManager $factory Builds a SessionManager
     *        for a key. Per-key Chrome profile isolation is the consumer's
     *        responsibility inside the factory, not something this class arranges.
     */
    public function __construct(
        private readonly \Closure $factory,
        private LoggerInterface $logger = new NullLogger(),
    ) {
    }

    /**
     * Return a live, authenticated SessionManager for $key. Memoized per key.
     *
     * @throws \Throwable whatever ensure() failed with.
     */
    public function get(string $key): SessionManager
    {
        $manager = $this->managers[$key] ?? $this->build($key);
        $result = $manager->ensure();

        if (!$result->success) {
            throw $result->error ?? new \RuntimeException('SessionManager::ensure() failed without an error.');
        }

        $this->managers[$key] = $manager;

        return $manager;
    }

    /**
     * Releases and drops the session held for $key. No-op if nothing is held.
     */
    public function release(string $key): void
    {
        if (!isset($this->managers[$key])) {
            return;
        }

        $manager = $this->managers[$key];
        unset($this->managers[$key]);
        $manager->release();
    }

    /**
     * Releases every session this pool holds — the graceful-shutdown path for
     * clean exit. Map is empty afterward.
     */
    public function closeAll(): void
    {
        foreach ($this->managers as $manager) {
            $manager->release();
        }

        $this->managers = [];
    }

    private function build(string $key): SessionManager
    {
        return ($this->factory)($key);
    }
}
