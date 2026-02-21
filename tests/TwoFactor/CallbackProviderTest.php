<?php

declare(strict_types=1);

namespace SessionForge\Tests\TwoFactor;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\TwoFactorException;
use SessionForge\TwoFactor\CallbackProvider;
use SessionForge\TwoFactorChallenge;

final class CallbackProviderTest extends TestCase
{
    public function testDelegatesToTheGivenCallbackAndPassesTheChallengeThrough(): void
    {
        $received = null;
        $provider = new CallbackProvider(function (TwoFactorChallenge $challenge) use (&$received): string {
            $received = $challenge;

            return '123456';
        });

        $challenge = new TwoFactorChallenge(key: 'account-42', method: 'sms');
        $code = $provider->getCode($challenge);

        self::assertSame('123456', $code);
        self::assertSame($challenge, $received);
    }

    public function testAcceptsAnArrayCallableNotJustClosures(): void
    {
        $provider = new CallbackProvider([self::class, 'staticCallbackFixture']);

        self::assertSame('static-code', $provider->getCode(new TwoFactorChallenge(key: 'account-42')));
    }

    public function testATwoFactorExceptionThrownByTheCallbackPropagatesUnwrapped(): void
    {
        $provider = new CallbackProvider(static function (): string {
            throw new TwoFactorException('code rejected by inbox poller');
        });

        $this->expectException(TwoFactorException::class);
        $this->expectExceptionMessage('code rejected by inbox poller');
        $provider->getCode(new TwoFactorChallenge(key: 'account-42'));
    }

    public function testAnyOtherExceptionThrownByTheCallbackIsWrappedInATwoFactorException(): void
    {
        $original = new \RuntimeException('inbox poll timed out');
        $provider = new CallbackProvider(static function () use ($original): string {
            throw $original;
        });

        try {
            $provider->getCode(new TwoFactorChallenge(key: 'account-42'));
            self::fail('Expected a TwoFactorException to be thrown.');
        } catch (TwoFactorException $e) {
            self::assertSame($original, $e->getPrevious());
        }
    }

    public static function staticCallbackFixture(TwoFactorChallenge $challenge): string
    {
        return 'static-code';
    }
}
