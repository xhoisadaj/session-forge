<?php

declare(strict_types=1);

namespace SessionForge\TwoFactor;

use OTPHP\TOTP;
use Psr\Clock\ClockInterface;
use SessionForge\Contracts\TwoFactorProvider;
use SessionForge\Exception\TwoFactorException;
use SessionForge\TwoFactorChallenge;

/**
 * Wraps a TOTP secret (RFC 6238) via `spomky-labs/otphp`. The challenge is
 * ignored — one secret produces one code stream.
 */
final class TotpProvider implements TwoFactorProvider
{
    private readonly TOTP $totp;

    public function __construct(string $secret, ?ClockInterface $clock = null)
    {
        if ($secret === '') {
            throw new \InvalidArgumentException('The TOTP secret must not be empty.');
        }

        $this->totp = TOTP::createFromSecret($secret, $clock ?? $this->systemClock());
    }

    /**
     * @throws TwoFactorException if the current code cannot be computed.
     */
    public function getCode(TwoFactorChallenge $challenge): string
    {
        try {
            return $this->totp->now();
        } catch (\Throwable $e) {
            throw new TwoFactorException('Unable to compute the current TOTP code.', previous: $e);
        }
    }

    private function systemClock(): ClockInterface
    {
        return new class () implements ClockInterface {
            public function now(): \DateTimeImmutable
            {
                return new \DateTimeImmutable();
            }
        };
    }
}
