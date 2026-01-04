<?php

declare(strict_types=1);

namespace SessionForge\Contracts;

use SessionForge\TwoFactorChallenge;

/**
 * Supplies 2FA codes for a challenge. One provider can serve multiple flows —
 * `TwoFactorChallenge` carries the context needed to tell them apart.
 */
interface TwoFactorProvider
{
    /**
     * Return the current 2FA code for this challenge.
     *
     * @throws \SessionForge\Exception\TwoFactorException if a code is unavailable.
     */
    public function getCode(TwoFactorChallenge $challenge): string;
}
