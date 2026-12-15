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
use Milpa\CacheConfig\CacheBackendInterface;
use Milpa\CacheConfig\CacheEntry;
use Milpa\CacheConfig\CacheItemPool;
use Milpa\CacheConfig\ConfigSchema;
use Milpa\CacheConfig\ConfigValidationException;
use Milpa\CacheConfig\FieldRule;
use Milpa\CacheConfig\FileCacheBackend;
use Milpa\CacheConfig\SimpleCache;
use PHPUnit\Framework\TestCase;

/**
 * F4.3 negative and positive falsifier for cache adapters and config validation (`decisions/0649`, row `8c`).
 *
 * Proves:
 * 1. Invalid configuration (missing key, wrong type, enum mismatch, out-of-range, unknown key) is
 *    rejected fail-closed with every violation collected; valid config yields immutable `ValidatedConfig`.
 * 2. Both `SimpleCache` (PSR-16) and `CacheItemPool` (PSR-6) run identically over swappable backends
 *    (`ArrayCacheBackend` and durable `FileCacheBackend`).
 * 3. Expired entries are evicted immediately and a failing backend raises `CacheBackendException`
 *    fail-closed — NEVER silently serving stale cached data as fresh.
 */
final class CacheConfigFalsifierTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/milpa-cache-falsifier-' . bin2hex(random_bytes(5));
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->dir)) {
            return;
        }
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->dir);
    }

    public function testInvalidConfigFailsClosedWithAllViolationsAndValidConfigReturnsTypedValues(): void
    {
        $schema = new ConfigSchema([
            'driver' => FieldRule::string(enum: ['array', 'file'], nonEmpty: true),
            'ttl' => FieldRule::int(min: 1, max: 3600),
            'ratio' => FieldRule::float(required: false, default: 0.5, min: 0.0, max: 1.0),
            'debug' => FieldRule::bool(required: false, default: false),
            'hosts' => FieldRule::array(nonEmpty: true),
            'label' => FieldRule::string(required: false, nonEmpty: true),
        ]);

        // Invalid config collects ALL violations at once (fail-closed).
        try {
            $schema->validate([
                'driver' => 'redis',
                'ttl' => 99999,
                'ratio' => -0.1,
                'debug' => 'yes',
                'hosts' => [],
                'label' => '   ',
                'rogue_key' => 123,
            ]);
            self::fail('Expected ConfigValidationException.');
        } catch (ConfigValidationException $error) {
            $v = $error->violations();
            self::assertArrayHasKey('driver', $v);
            self::assertArrayHasKey('ttl', $v);
            self::assertArrayHasKey('ratio', $v);
            self::assertArrayHasKey('debug', $v);
            self::assertArrayHasKey('hosts', $v);
            self::assertArrayHasKey('label', $v);
            self::assertArrayHasKey('rogue_key', $v);
            self::assertCount(7, $v);
        }

        // Missing required keys also fail closed.
        try {
            $schema->validate([]);
            self::fail('Expected ConfigValidationException for missing required keys.');
        } catch (ConfigValidationException $error) {
            self::assertArrayHasKey('driver', $error->violations());
            self::assertArrayHasKey('ttl', $error->violations());
            self::assertArrayHasKey('hosts', $error->violations());
        }

        // Valid config populates defaults and coerces int -> float cleanly.
        $cfg = $schema->validate([
            'driver' => 'file',
            'ttl' => 120,
            'ratio' => 1,
            'hosts' => ['127.0.0.1'],
        ]);
        self::assertSame('file', $cfg->string('driver'));
        self::assertSame(120, $cfg->int('ttl'));
        self::assertSame(1.0, $cfg->float('ratio'));
        self::assertFalse($cfg->bool('debug'));
        self::assertSame(['127.0.0.1'], $cfg->array('hosts'));
        self::assertArrayNotHasKey('label', $cfg->all());
    }

    public function testSwappableBackendsAndBackendFailureNeverServesStaleAsFresh(): void
    {
        $now = 1_700_000_000;
        $clock = static function () use (&$now): int {
            return $now;
        };

        // Run identical PSR-16 + PSR-6 contract over both ArrayCacheBackend and FileCacheBackend.
        foreach ([new ArrayCacheBackend(), new FileCacheBackend($this->dir)] as $backend) {
            $simple = new SimpleCache($backend, $clock);
            $pool = new CacheItemPool($backend, $clock);

            self::assertTrue($simple->set('rate_usd', '19.50', ttl: 30));
            self::assertTrue($simple->has('rate_usd'));
            self::assertSame('19.50', $simple->get('rate_usd'));

            // PSR-6 sees the exact same entry from the shared swappable backend.
            $item = $pool->getItem('rate_usd');
            self::assertTrue($item->isHit());
            self::assertSame('19.50', $item->get());

            // Advance clock past TTL -> evicted immediately, never served as stale!
            $now += 31;
            self::assertFalse($simple->has('rate_usd'));
            self::assertSame('miss', $simple->get('rate_usd', 'miss'));
            self::assertFalse($pool->getItem('rate_usd')->isHit());
            self::assertNull($pool->getItem('rate_usd')->get());

            // PSR-6 write + expiry.
            $fresh = $pool->getItem('token_meta')->set(['v' => 2])->expiresAfter(new \DateInterval('PT20S'));
            self::assertTrue($pool->save($fresh));
            self::assertSame(['v' => 2], $simple->get('token_meta'));
            $now += 25;
            self::assertFalse($pool->hasItem('token_meta'));
        }

        // Backend outage simulation: after a healthy read, backend goes down -> MUST fail closed, never serve stale!
        $outage = false;
        $inner = new ArrayCacheBackend();
        $flaky = new class ($inner, $outage) implements CacheBackendInterface {
            public function __construct(
                private readonly ArrayCacheBackend $inner,
                private bool &$down,
            ) {
            }

            public function read(string $key): ?CacheEntry
            {
                if ($this->down) {
                    throw new CacheBackendException('backend unreachable');
                }

                return $this->inner->read($key);
            }

            public function write(string $key, mixed $value, ?int $expiresAt): void
            {
                $this->inner->write($key, $value, $expiresAt);
            }

            public function delete(string $key): bool
            {
                return $this->inner->delete($key);
            }

            public function clear(): bool
            {
                return $this->inner->clear();
            }
        };

        $simple = new SimpleCache($flaky, $clock);
        $pool = new CacheItemPool($flaky, $clock);
        $simple->set('price', 99, ttl: 60);
        self::assertSame(99, $simple->get('price'));

        // Backend drops while caller attempts to read -> both PSR-16 and PSR-6 fail closed!
        $outage = true;
        try {
            $simple->get('price', 'fallback');
            self::fail('PSR-16 must fail closed on backend outage instead of serving stale.');
        } catch (CacheBackendException $error) {
            self::assertStringContainsString('unreachable', $error->getMessage());
        }

        $this->expectException(CacheBackendException::class);
        $pool->getItem('price');
    }
}
