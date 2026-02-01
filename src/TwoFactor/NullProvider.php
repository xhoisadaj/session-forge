<?php

declare(strict_types=1);

namespace SessionForge\TwoFactor;

use SessionForge\Contracts\TwoFactorProvider;
use SessionForge\Exception\TwoFactorException;
use SessionForge\TwoFactorChallenge;

/**
 * Throws whenever a code is requested. The default for flows with no 2FA —
 * makes "2FA unexpectedly required" a loud failure instead of a silent hang.
 */
final class NullProvider implements TwoFactorProvider
{
    /**
     * @throws TwoFactorException always.
     */
    public function getCode(TwoFactorChallenge $challenge): string
    {
        throw new TwoFactorException(sprintf(
            'No 2FA provider configured, but a code was requested for key "%s".',
            $challenge->key,
        ));
    }
}
