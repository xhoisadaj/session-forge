<?php

declare(strict_types=1);

namespace SessionForge\Tests\Store;

use PHPUnit\Framework\TestCase;
use SessionForge\Exception\SessionStoreException;
use SessionForge\SessionState;
use SessionForge\Store\FileStore;

final class FileStoreTest extends TestCase
{
    private string $baseDir;

    protected function setUp(): void
    {
        $this->baseDir = sys_get_temp_dir() . '/session-forge-test-' . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->baseDir)) {
            return;
        }

        foreach (glob($this->baseDir . '/*') ?: [] as $file) {
            unlink($file);
        }

        rmdir($this->baseDir);
    }

    public function testHasReturnsFalseWhenNothingStored(): void
    {
        $store = new FileStore($this->baseDir);

        self::assertFalse($store->has('account-42'));
    }

    public function testLoadReturnsNullWhenNothingStored(): void
    {
        $store = new FileStore($this->baseDir);

        self::assertNull($store->load('account-42'));
    }

    public function testSaveThenLoadRoundTrips(): void
    {
        $store = new FileStore($this->baseDir);
        $createdAt = new \DateTimeImmutable('2026-01-01T00:00:00+00:00');
        $state = new SessionState(
            cookies: [['name' => 'sid', 'value' => 'abc']],
            metadata: ['tenant' => 'acme'],
            createdAt: $createdAt,
        );

        $store->save('account-42', $state);
        $loaded = $store->load('account-42');

        self::assertNotNull($loaded);
        self::assertSame($state->cookies, $loaded->cookies);
        self::assertSame($state->metadata, $loaded->metadata);
        self::assertSame(
            $createdAt->format(\DateTimeInterface::ATOM),
            $loaded->createdAt?->format(\DateTimeInterface::ATOM),
        );
    }

    public function testSaveCreatesBaseDirectoryIfMissing(): void
    {
        self::assertDirectoryDoesNotExist($this->baseDir);

        $store = new FileStore($this->baseDir);
        $store->save('account-42', new SessionState(cookies: []));

        self::assertDirectoryExists($this->baseDir);
    }

    public function testHasReturnsTrueAfterSave(): void
    {
        $store = new FileStore($this->baseDir);
        $store->save('account-42', new SessionState(cookies: []));

        self::assertTrue($store->has('account-42'));
    }

    public function testClearRemovesStoredSession(): void
    {
        $store = new FileStore($this->baseDir);
        $store->save('account-42', new SessionState(cookies: []));

        $store->clear('account-42');

        self::assertFalse($store->has('account-42'));
        self::assertNull($store->load('account-42'));
    }

    public function testClearIsNoOpWhenNothingStored(): void
    {
        $store = new FileStore($this->baseDir);

        $store->clear('account-42');

        self::assertFalse($store->has('account-42'));
    }

    public function testDifferentKeysAreIsolated(): void
    {
        $store = new FileStore($this->baseDir);
        $stateA = new SessionState(cookies: [['name' => 'a']]);
        $stateB = new SessionState(cookies: [['name' => 'b']]);

        $store->save('account-a', $stateA);
        $store->save('account-b', $stateB);
        $store->clear('account-a');

        self::assertFalse($store->has('account-a'));
        self::assertTrue($store->has('account-b'));
        self::assertSame($stateB->cookies, $store->load('account-b')?->cookies);
    }

    public function testLoadThrowsSessionStoreExceptionOnCorruptData(): void
    {
        mkdir($this->baseDir, 0777, true);
        $path = $this->baseDir . '/' . hash('sha256', 'account-42') . '.json';
        file_put_contents($path, 'not valid json');

        $store = new FileStore($this->baseDir);

        $this->expectException(SessionStoreException::class);
        $store->load('account-42');
    }

    public function testLoadThrowsSessionStoreExceptionOnAnEmptyJsonObject(): void
    {
        mkdir($this->baseDir, 0777, true);
        $path = $this->baseDir . '/' . hash('sha256', 'account-42') . '.json';
        file_put_contents($path, '{}');

        $store = new FileStore($this->baseDir);

        $this->expectException(SessionStoreException::class);
        $store->load('account-42');
    }

    public function testLoadThrowsSessionStoreExceptionWhenCookiesKeyIsMissing(): void
    {
        mkdir($this->baseDir, 0777, true);
        $path = $this->baseDir . '/' . hash('sha256', 'account-42') . '.json';
        file_put_contents($path, json_encode(['metadata' => ['tenant' => 'acme']]));

        $store = new FileStore($this->baseDir);

        $this->expectException(SessionStoreException::class);
        $store->load('account-42');
    }

    public function testSaveProducesAFullyValidFileWithNoLeftoverTempFiles(): void
    {
        $store = new FileStore($this->baseDir);
        $store->save('account-42', new SessionState(cookies: [['name' => 'sid', 'value' => 'abc']]));

        $loaded = $store->load('account-42');

        self::assertNotNull($loaded);
        self::assertSame([['name' => 'sid', 'value' => 'abc']], $loaded->cookies);

        $entries = scandir($this->baseDir);
        self::assertIsArray($entries);
        $files = array_values(array_diff($entries, ['.', '..']));
        self::assertCount(1, $files);
        self::assertStringEndsNotWith('.tmp', $files[0]);
    }

    public function testSaveCreatesTheBaseDirectoryWithRestrictedPermissions(): void
    {
        $store = new FileStore($this->baseDir);
        $store->save('account-42', new SessionState(cookies: []));

        self::assertSame(0700, fileperms($this->baseDir) & 0777);
    }

    public function testSaveCreatesTheSessionFileWithRestrictedPermissions(): void
    {
        $store = new FileStore($this->baseDir);
        $store->save('account-42', new SessionState(cookies: []));

        $path = $this->baseDir . '/' . hash('sha256', 'account-42') . '.json';

        self::assertSame(0600, fileperms($path) & 0777);
    }
}
