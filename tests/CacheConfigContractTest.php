<?php

/**
 * This file is part of milpa/cache-config — PSR-16/PSR-6 cache adapters and config schema validation for Milpa apps.
 *
 * (c) Rodrigo Vicente - TeamX Agency — https://teamx.agency <hola@teamx.agency>
 *
 * @license Apache-2.0
 *
 * @link    https://github.com/getmilpa/cache-config
 */

declare(strict_types=1);

namespace Milpa\CacheConfig\Tests;

use Milpa\CacheConfig\ArrayCacheBackend;
use Milpa\CacheConfig\CacheBackendException;
use Milpa\CacheConfig\CacheItemPool;
use Milpa\CacheConfig\ConfigSchema;
use Milpa\CacheConfig\FieldRule;
use Milpa\CacheConfig\FileCacheBackend;
use Milpa\CacheConfig\InvalidCacheKeyException;
use Milpa\CacheConfig\SimpleCache;
use Milpa\CacheConfig\ValidatedConfig;
use PHPUnit\Framework\TestCase;
use Psr\Cache\CacheItemInterface;

/**
 * Unit and edge-case tests for {@see SimpleCache}, {@see CacheItemPool}, {@see FileCacheBackend},
 * {@see ConfigSchema}, and {@see ValidatedConfig}.
 */
final class CacheConfigContractTest extends TestCase
{
    public function testSimpleCacheBatchZeroTtlClearAndKeyValidation(): void
    {
        $now = 2000;
        $cache = new SimpleCache(new ArrayCacheBackend(), static fn (): int => $now);

        self::assertTrue($cache->setMultiple(['a' => 1, 'b' => 2], new \DateInterval('PT10S')));
        self::assertSame(['a' => 1, 'b' => 2, 'c' => 'd'], iterator_to_array($cache->getMultiple(['a', 'b', 'c'], 'd')));

        // Non-positive TTL immediately deletes key.
        self::assertTrue($cache->set('a', 99, 0));
        self::assertFalse($cache->has('a'));

        self::assertTrue($cache->deleteMultiple(['b']));
        self::assertFalse($cache->has('b'));

        $cache->set('keep', 'yes');
        self::assertTrue($cache->clear());
        self::assertFalse($cache->has('keep'));

        // Default system clock path.
        $realClock = new SimpleCache(new ArrayCacheBackend());
        $realClock->set('k', 'v');
        self::assertSame('v', $realClock->get('k'));

        try {
            $cache->get('bad:key');
            self::fail('Expected InvalidCacheKeyException.');
        } catch (InvalidCacheKeyException) {
            // Expected.
        }

        $this->expectException(InvalidCacheKeyException::class);
        $cache->setMultiple([0 => 'numeric-key']);
    }

    public function testCacheItemPoolDeferredCommitDeleteItemsExpiresAtAndForeignItemGuard(): void
    {
        $now = 3000;
        $pool = new CacheItemPool(new ArrayCacheBackend(), static fn (): int => $now);

        $i1 = $pool->getItem('k1')->set('v1')->expiresAt(new \DateTimeImmutable('@3060'));
        $i2 = $pool->getItem('k2')->set('v2')->expiresAfter(0);
        self::assertTrue($pool->saveDeferred($i1));
        self::assertTrue($pool->saveDeferred($i2));
        self::assertTrue($pool->commit());

        $items = iterator_to_array($pool->getItems(['k1', 'k2']));
        self::assertTrue($items['k1']->isHit());
        self::assertSame('v1', $items['k1']->get());
        self::assertFalse($items['k2']->isHit());

        self::assertTrue($pool->deleteItems(['k1']));
        self::assertFalse($pool->hasItem('k1'));
        self::assertTrue($pool->clear());

        // Default clock path.
        $defaultPool = new CacheItemPool(new ArrayCacheBackend());
        $item = $defaultPool->getItem('live')->set('ok')->expiresAfter(60);
        self::assertTrue($defaultPool->save($item));
        self::assertTrue($defaultPool->hasItem('live'));

        $foreign = new class () implements CacheItemInterface {
            public function getKey(): string
            {
                return 'x';
            }

            public function get(): mixed
            {
                return null;
            }

            public function isHit(): bool
            {
                return false;
            }

            public function set(mixed $value): static
            {
                return $this;
            }

            public function expiresAt(?\DateTimeInterface $expiration): static
            {
                return $this;
            }

            public function expiresAfter(int|\DateInterval|null $time): static
            {
                return $this;
            }
        };

        try {
            $pool->save($foreign);
            self::fail('Expected InvalidCacheKeyException for foreign CacheItemInterface.');
        } catch (InvalidCacheKeyException) {
            // Expected.
        }

        $this->expectException(InvalidCacheKeyException::class);
        $pool->saveDeferred($foreign);
    }

    public function testFileCacheBackendEdgeCasesAndCorruptionFailClosed(): void
    {
        try {
            new FileCacheBackend('   ');
            self::fail('Expected InvalidArgumentException.');
        } catch (\InvalidArgumentException) {
            // Expected.
        }

        $dir = sys_get_temp_dir() . '/milpa-file-cache-edge-' . bin2hex(random_bytes(5));
        $backend = new FileCacheBackend($dir);
        self::assertTrue($backend->clear());
        self::assertTrue($backend->delete('nonexistent'));

        $backend->write('good', ['a' => 1], null);
        self::assertSame(['a' => 1], $backend->read('good')?->value);
        self::assertTrue($backend->clear());
        self::assertNull($backend->read('good'));

        // Unserializable value fails closed.
        try {
            $backend->write('nan', \NAN, null);
            self::fail('Expected CacheBackendException on NaN.');
        } catch (CacheBackendException) {
            // Expected.
        }

        // Corrupted JSON and corrupted expires_at fail closed.
        $badFile = $dir . '/' . hash('sha256', 'corrupt') . '.cache.json';
        file_put_contents($badFile, '{bad');
        try {
            $backend->read('corrupt');
            self::fail('Expected CacheBackendException on corrupt JSON.');
        } catch (CacheBackendException) {
            // Expected.
        }

        file_put_contents($badFile, '{"value":1,"expires_at":"not-an-int"}');
        try {
            $backend->read('corrupt');
            self::fail('Expected CacheBackendException on corrupt expires_at.');
        } catch (CacheBackendException) {
            // Expected.
        } finally {
            foreach (glob($dir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($dir);
        }
    }

    public function testConfigSchemaAllowUnknownKeysAndValidatedConfigTypeGuards(): void
    {
        $schema = new ConfigSchema([
            'min_check' => FieldRule::int(min: 10),
        ], allowUnknownKeys: true);

        try {
            $schema->validate(['min_check' => 5]);
            self::fail('Expected ConfigValidationException for min bound.');
        } catch (\Milpa\CacheConfig\ConfigValidationException $e) {
            self::assertStringContainsString('>= 10', $e->violations()['min_check']);
        }

        $cfg = $schema->validate(['min_check' => 10, 'extra' => 'kept']);
        self::assertSame('kept', $cfg->get('extra'));

        $typed = new ValidatedConfig(['s' => 1, 'i' => 'x', 'f' => 'x', 'b' => 1, 'a' => 'x']);
        $checks = [
            static fn (): mixed => $typed->get('missing'),
            static fn (): string => $typed->string('s'),
            static fn (): int => $typed->int('i'),
            static fn (): float => $typed->float('f'),
            static fn (): bool => $typed->bool('b'),
            static fn (): array => $typed->array('a'),
        ];
        foreach ($checks as $call) {
            try {
                $call();
                self::fail('Expected type guard exception.');
            } catch (\OutOfBoundsException|\UnexpectedValueException) {
                // Expected.
            }
        }
    }
}
