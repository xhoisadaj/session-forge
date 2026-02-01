<?php

declare(strict_types=1);

namespace SessionForge;

/**
 * Context for a single 2FA code request, passed to `TwoFactorProvider::getCode()`.
 */
final readonly class TwoFactorChallenge
{
    /**
     * @param string      $key     Which session/account this challenge belongs to.
     * @param string|null $method  'totp' | 'sms' | 'email' | a vendor-specific label.
     * @param array<string, mixed> $context Anything the `authenticate()` hook passes.
     */
    public function __construct(
        public string $key,
        public ?string $method = null,
        public array $context = [],
    ) {
    }
}
