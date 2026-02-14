<?php

declare(strict_types=1);

namespace SessionForge\Tests;

use PHPUnit\Framework\TestCase;
use SessionForge\AuthResult;
use SessionForge\AuthState;

final class AuthResultTest extends TestCase
{
    public function testOkBuildsASuccessfulResult(): void
    {
        $result = AuthResult::ok(AuthState::Authenticated, 2);

        self::assertTrue($result->success);
        self::assertSame(AuthState::Authenticated, $result->finalState);
        self::assertSame(2, $result->attempts);
        self::assertNull($result->error);
    }

    public function testFailedBuildsAFailedResultWithUnknownFinalState(): void
    {
        $error = new \RuntimeException('boom');
        $result = AuthResult::failed($error, 4);

        self::assertFalse($result->success);
        self::assertSame(AuthState::Unknown, $result->finalState);
        self::assertSame(4, $result->attempts);
        self::assertSame($error, $result->error);
    }
}
