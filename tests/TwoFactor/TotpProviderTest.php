<?php

declare(strict_types=1);

namespace SessionForge\Tests\TwoFactor;

use ParagonIE\ConstantTime\Base32;
use PHPUnit\Framework\TestCase;
use Psr\Clock\ClockInterface;
use SessionForge\TwoFactor\TotpProvider;
use SessionForge\TwoFactorChallenge;

final class TotpProviderTest extends TestCase
{
    private const SECRET = 'JBSWY3DPEHPK3PXP';

    public function testGetCodeReturnsASixDigitNumericCode(): void
    {
        $provider = new TotpProvider(self::SECRET);

        $code = $provider->getCode(new TwoFactorChallenge(key: 'account-42', method: 'totp'));

        self::assertMatchesRegularExpression('/^\d{6}$/', $code);
    }

    public function testGetCodeIsStableWithinTheSameTimeStep(): void
    {
        $provider = new TotpProvider(self::SECRET);
        $challenge = new TwoFactorChallenge(key: 'account-42', method: 'totp');

        self::assertSame($provider->getCode($challenge), $provider->getCode($challenge));
    }

    public function testConstructorRejectsAnEmptySecret(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TotpProvider('');
    }

    /**
     * RFC 6238 Appendix B test vector: ASCII secret "12345678901234567890" at
     * Unix timestamp 59 produces the SHA1/8-digit code "94287082". This
     * library defaults to 6 digits, and since truncation is a modulo, the
     * 6-digit code is always the last 6 digits of the 8-digit one: "287082".
     */
    public function testGetCodeMatchesTheRfc6238TestVectorWithAFixedClock(): void
    {
        $secret = Base32::encodeUpper('12345678901234567890');
        $clock = $this->clockFixedAt(59);

        $provider = new TotpProvider($secret, $clock);

        self::assertSame(
            '287082',
            $provider->getCode(new TwoFactorChallenge(key: 'account-42', method: 'totp')),
        );
    }

    private function clockFixedAt(int $timestamp): ClockInterface
    {
        return new class ($timestamp) implements ClockInterface {
            public function __construct(private readonly int $timestamp)
            {
            }

            public function now(): \DateTimeImmutable
            {
                return (new \DateTimeImmutable())->setTimestamp($this->timestamp);
            }
        };
    }
}
