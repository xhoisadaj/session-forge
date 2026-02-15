<?php

declare(strict_types=1);

namespace SessionForge\Tests\Store;

use PHPUnit\Framework\TestCase;
use SessionForge\SessionState;
use SessionForge\Store\InMemoryStore;

final class InMemoryStoreTest extends TestCase
{
    public function testHasReturnsFalseWhenNothingStored(): void
    {
        $store = new InMemoryStore();

        self::assertFalse($store->has('account-42'));
    }

    public function testLoadReturnsNullWhenNothingStored(): void
    {
        $store = new InMemoryStore();

        self::assertNull($store->load('account-42'));
    }

    public function testSaveThenLoadRoundTrips(): void
    {
        $store = new InMemoryStore();
        $state = new SessionState(cookies: [['name' => 'sid', 'value' => 'abc']]);

        $store->save('account-42', $state);

        self::assertSame($state, $store->load('account-42'));
    }

    public function testHasReturnsTrueAfterSave(): void
    {
        $store = new InMemoryStore();
        $store->save('account-42', new SessionState(cookies: []));

        self::assertTrue($store->has('account-42'));
    }

    public function testClearRemovesStoredSession(): void
    {
        $store = new InMemoryStore();
        $store->save('account-42', new SessionState(cookies: []));

        $store->clear('account-42');

        self::assertFalse($store->has('account-42'));
        self::assertNull($store->load('account-42'));
    }

    public function testClearIsNoOpWhenNothingStored(): void
    {
        $store = new InMemoryStore();

        $store->clear('account-42');

        self::assertFalse($store->has('account-42'));
    }

    public function testDifferentKeysAreIsolated(): void
    {
        $store = new InMemoryStore();
        $stateA = new SessionState(cookies: [['name' => 'a']]);
        $stateB = new SessionState(cookies: [['name' => 'b']]);

        $store->save('account-a', $stateA);
        $store->save('account-b', $stateB);
        $store->clear('account-a');

        self::assertFalse($store->has('account-a'));
        self::assertTrue($store->has('account-b'));
        self::assertSame($stateB, $store->load('account-b'));
    }
}
