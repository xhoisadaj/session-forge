<?php

declare(strict_types=1);

namespace SessionForge\Tests;

use PHPUnit\Framework\TestCase;
use SessionForge\TwoFactorChallenge;

final class TwoFactorChallengeTest extends TestCase
{
    public function testConstructorDefaults(): void
    {
        $challenge = new TwoFactorChallenge(key: 'account-42');

        self::assertSame('account-42', $challenge->key);
        self::assertNull($challenge->method);
        self::assertSame([], $challenge->context);
    }

    public function testConstructorWithAllFields(): void
    {
        $challenge = new TwoFactorChallenge(
            key: 'account-42',
            method: 'totp',
            context: ['attempt' => 1],
        );

        self::assertSame('account-42', $challenge->key);
        self::assertSame('totp', $challenge->method);
        self::assertSame(['attempt' => 1], $challenge->context);
    }
}
