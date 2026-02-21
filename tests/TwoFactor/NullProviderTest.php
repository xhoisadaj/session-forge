<?php

declare(strict_types=1);

namespace SessionForge\Tests\TwoFactor;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\TwoFactorException;
use SessionForge\TwoFactor\NullProvider;
use SessionForge\TwoFactorChallenge;

final class NullProviderTest extends TestCase
{
    public function testThrowsTwoFactorExceptionWhenCodeRequested(): void
    {
        $provider = new NullProvider();

        $this->expectException(TwoFactorException::class);
        $provider->getCode(new TwoFactorChallenge(key: 'account-42'));
    }
}
