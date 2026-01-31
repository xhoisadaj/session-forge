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
     * Re-validates via ensure() on every call (no freshness window in v0.1). A
     * failing manager is torn down and rebuilt once; if the rebuild also fails,
     * the error propagates and nothing failed is left memoized.
     *
     * @throws \Throwable whatever ensure() failed with, if both the existing
     *         and freshly rebuilt manager fail.
     */
    public function get(string $key): SessionManager
    {
        $manager = $this->managers[$key] ?? $this->build($key);
        $error = $this->ensureOrError($manager);

        if ($error === null) {
            $this->managers[$key] = $manager;

            return $manager;
        }

        $this->logger->warning('Pooled session failed to validate, rebuilding.', [
            'key' => $key,
            'error' => $error->getMessage(),
        ]);

        unset($this->managers[$key]);
        $this->safeRelease($manager, $key);

        $fresh = $this->build($key);
        $freshError = $this->ensureOrError($fresh);

        if ($freshError !== null) {
            $this->safeRelease($fresh, $key);

            throw $freshError;
        }

        $this->managers[$key] = $fresh;

        return $fresh;
    }

    /**
     * Releases and drops the session held for $key (crash-safe — a throwing
     * release() is logged, not propagated). No-op if nothing is held.
     */
    public function release(string $key): void
    {
        if (!isset($this->managers[$key])) {
            return;
        }

        $manager = $this->managers[$key];
        unset($this->managers[$key]);
        $this->safeRelease($manager, $key);
    }

    /**
     * Releases every session this pool holds — the graceful-shutdown path for
     * clean exit. Crash-safe: a throwing release() is logged and skipped,
     * never blocking the rest. Map is empty afterward.
     */
    public function closeAll(): void
    {
        foreach ($this->managers as $key => $manager) {
            $this->safeRelease($manager, $key);
        }

        $this->managers = [];
    }

    private function build(string $key): SessionManager
    {
        return ($this->factory)($key);
    }

    /**
     * Normalizes both failure modes (thrown exception, or AuthResult::failed())
     * into one return value: null on success, the failure's Throwable otherwise.
     */
    private function ensureOrError(SessionManager $manager): ?\Throwable
    {
        try {
            $result = $manager->ensure();
        } catch (\Throwable $e) {
            return $e;
        }

        if ($result->success) {
            return null;
        }

        return $result->error ?? new \RuntimeException('SessionManager::ensure() failed without an error.');
    }

    private function safeRelease(SessionManager $manager, string $key): void
    {
        try {
            $manager->release();
        } catch (\Throwable $e) {
            $this->logger->warning('release() failed while tearing down a session.', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
