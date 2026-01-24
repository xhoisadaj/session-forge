<?php

declare(strict_types=1);

namespace SessionForge\Store;

use SessionForge\Contracts\SessionStore;
use SessionForge\Exception\SessionStoreException;
use SessionForge\SessionState;

/**
 * JSON-per-key `SessionStore` under a base directory; keys are hashed into
 * path-safe filenames.
 *
 * Writes are atomic (temp file + `rename()`) so a crash or concurrent write
 * can't leave a corrupt file. Directory is `0700`, files `0600` — this is
 * cookie/session material and must not be world-readable.
 */
final class FileStore implements SessionStore
{
    public function __construct(
        private readonly string $baseDir,
    ) {
    }

    /**
     * @throws SessionStoreException if the file exists but cannot be read or parsed.
     */
    public function load(string $key): ?SessionState
    {
        $path = $this->pathFor($key);

        if (!is_file($path)) {
            return null;
        }

        $contents = @file_get_contents($path);
        if ($contents === false) {
            throw new SessionStoreException(sprintf('Unable to read session file for key "%s".', $key));
        }

        try {
            $data = json_decode($contents, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new SessionStoreException(sprintf('Corrupt session data for key "%s".', $key), previous: $e);
        }

        if (!is_array($data)) {
            throw new SessionStoreException(sprintf('Corrupt session data for key "%s".', $key));
        }

        /** @var array<string, mixed> $data */
        try {
            return SessionState::fromArray($data);
        } catch (\Throwable $e) {
            throw new SessionStoreException(sprintf('Corrupt session data for key "%s".', $key), previous: $e);
        }
    }

    /**
     * @throws SessionStoreException if the base directory cannot be created,
     *         the file cannot be written, or its permissions cannot be set.
     */
    public function save(string $key, SessionState $state): void
    {
        $this->ensureBaseDirExists();

        try {
            $json = json_encode($state->toArray(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT);
        } catch (\JsonException $e) {
            throw new SessionStoreException(sprintf('Unable to encode session state for key "%s".', $key), previous: $e);
        }

        $path = $this->pathFor($key);
        $tmpPath = $path . '.' . bin2hex(random_bytes(8)) . '.tmp';

        if (@file_put_contents($tmpPath, $json) === false) {
            throw new SessionStoreException(sprintf('Unable to write session file for key "%s".', $key));
        }

        if (!@chmod($tmpPath, 0600)) {
            @unlink($tmpPath);

            throw new SessionStoreException(sprintf('Unable to set permissions on session file for key "%s".', $key));
        }

        if (!@rename($tmpPath, $path)) {
            @unlink($tmpPath);

            throw new SessionStoreException(sprintf('Unable to finalize session file for key "%s".', $key));
        }
    }

    public function has(string $key): bool
    {
        return is_file($this->pathFor($key));
    }

    /**
     * @throws SessionStoreException if the file exists but cannot be deleted.
     */
    public function clear(string $key): void
    {
        $path = $this->pathFor($key);

        if (is_file($path) && !@unlink($path)) {
            throw new SessionStoreException(sprintf('Unable to delete session file for key "%s".', $key));
        }
    }

    private function pathFor(string $key): string
    {
        return rtrim($this->baseDir, '/\\') . DIRECTORY_SEPARATOR . hash('sha256', $key) . '.json';
    }

    /**
     * @throws SessionStoreException if the directory does not exist and cannot be created.
     */
    private function ensureBaseDirExists(): void
    {
        if (is_dir($this->baseDir)) {
            return;
        }

        if (!@mkdir($this->baseDir, 0700, true) && !is_dir($this->baseDir)) {
            throw new SessionStoreException(sprintf('Unable to create session store directory "%s".', $this->baseDir));
        }
    }
}
