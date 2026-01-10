<?php

declare(strict_types=1);

namespace SessionForge;

/**
 * The outcome of a `SessionManager::ensure()` call.
 */
final readonly class AuthResult
{
    public function __construct(
        public bool $success,
        public AuthState $finalState,
        public int $attempts,
        public ?\Throwable $error = null,
    ) {
    }

    public static function ok(AuthState $s, int $attempts): self
    {
        return new self(success: true, finalState: $s, attempts: $attempts);
    }

    public static function failed(\Throwable $e, int $attempts): self
    {
        return new self(success: false, finalState: AuthState::Unknown, attempts: $attempts, error: $e);
    }
}
