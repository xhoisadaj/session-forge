<?php

declare(strict_types=1);

namespace SessionForge\Tests;

use PHPUnit\Framework\TestCase;
use SessionForge\SessionState;

final class SessionStateTest extends TestCase
{
    public function testConstructorDefaults(): void
    {
        $state = new SessionState(cookies: [['name' => 'sid', 'value' => 'abc']]);

        self::assertSame([['name' => 'sid', 'value' => 'abc']], $state->cookies);
        self::assertSame([], $state->metadata);
        self::assertNull($state->createdAt);
        self::assertNull($state->lastUsedAt);
    }

    public function testWithLastUsedAtReturnsNewInstanceWithOnlyThatFieldChanged(): void
    {
        $createdAt = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $original = new SessionState(
            cookies: [['name' => 'sid', 'value' => 'abc']],
            metadata: ['tenant' => 'acme'],
            createdAt: $createdAt,
        );

        $newLastUsedAt = new \DateTimeImmutable('2026-01-02T00:00:00+00:00');
        $updated = $original->withLastUsedAt($newLastUsedAt);

        self::assertNotSame($original, $updated);
        self::assertSame($newLastUsedAt, $updated->lastUsedAt);
        self::assertSame($original->cookies, $updated->cookies);
        self::assertSame($original->metadata, $updated->metadata);
        self::assertSame($original->createdAt, $updated->createdAt);
        self::assertNull($original->lastUsedAt);
    }

    public function testWithMetadataReturnsNewInstanceWithOnlyThatFieldChanged(): void
    {
        $original = new SessionState(
            cookies: [['name' => 'sid', 'value' => 'abc']],
            metadata: ['tenant' => 'acme'],
        );

        $updated = $original->withMetadata(['tenant' => 'acme', 'lastUrl' => '/dashboard']);

        self::assertNotSame($original, $updated);
        self::assertSame(['tenant' => 'acme', 'lastUrl' => '/dashboard'], $updated->metadata);
        self::assertSame($original->cookies, $updated->cookies);
        self::assertSame(['tenant' => 'acme'], $original->metadata);
    }

    public function testToArraySerializesDatesToAtomStrings(): void
    {
        $createdAt = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $lastUsedAt = new \DateTimeImmutable('2026-01-02T00:00:00+00:00');
        $state = new SessionState(
            cookies: [['name' => 'sid', 'value' => 'abc']],
            metadata: ['tenant' => 'acme'],
            createdAt: $createdAt,
            lastUsedAt: $lastUsedAt,
        );

        self::assertSame(
            [
                'cookies' => [['name' => 'sid', 'value' => 'abc']],
                'metadata' => ['tenant' => 'acme'],
                'createdAt' => $createdAt->format(\DateTimeInterface::ATOM),
                'lastUsedAt' => $lastUsedAt->format(\DateTimeInterface::ATOM),
            ],
            $state->toArray(),
        );
    }

    public function testToArrayWithNullDatesSerializesNull(): void
    {
        $state = new SessionState(cookies: []);

        $array = $state->toArray();

        self::assertNull($array['createdAt']);
        self::assertNull($array['lastUsedAt']);
    }

    public function testFromArrayRoundTripsToArray(): void
    {
        $createdAt = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $lastUsedAt = new \DateTimeImmutable('2026-01-02T00:00:00+00:00');
        $original = new SessionState(
            cookies: [['name' => 'sid', 'value' => 'abc']],
            metadata: ['tenant' => 'acme'],
            createdAt: $createdAt,
            lastUsedAt: $lastUsedAt,
        );

        $rebuilt = SessionState::fromArray($original->toArray());

        self::assertSame($original->cookies, $rebuilt->cookies);
        self::assertSame($original->metadata, $rebuilt->metadata);
        self::assertSame(
            $original->createdAt?->format(\DateTimeInterface::ATOM),
            $rebuilt->createdAt?->format(\DateTimeInterface::ATOM),
        );
        self::assertSame(
            $original->lastUsedAt?->format(\DateTimeInterface::ATOM),
            $rebuilt->lastUsedAt?->format(\DateTimeInterface::ATOM),
        );
    }

    public function testFromArrayDefaultsMissingMetadataToEmptyArray(): void
    {
        $rebuilt = SessionState::fromArray(['cookies' => []]);

        self::assertSame([], $rebuilt->metadata);
        self::assertNull($rebuilt->createdAt);
        self::assertNull($rebuilt->lastUsedAt);
    }

    public function testFromArrayThrowsTypeErrorWhenCookiesKeyIsMissing(): void
    {
        $this->expectException(\TypeError::class);
        SessionState::fromArray([]);
    }

    public function testFromArrayThrowsTypeErrorWhenCookiesIsNotAnArray(): void
    {
        $this->expectException(\TypeError::class);
        SessionState::fromArray(['cookies' => 'not-an-array']);
    }
}
