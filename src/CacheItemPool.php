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

namespace Milpa\CacheConfig;

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

/**
 * PSR-6 CacheItemPool adapter over any swappable {@see CacheBackendInterface}.
 *
 * Expired items are evicted immediately as cache misses and backend failures propagate
 * {@see CacheBackendException} fail-closed without serving stale items.
 */
final class CacheItemPool implements CacheItemPoolInterface
{
    private readonly \Closure $clock;

    /** @var array<string, CacheItem> */
    private array $deferred = [];

    /**
     * @param (callable(): int)|null $clock optional deterministic UTC epoch clock
     */
    public function __construct(
        private readonly CacheBackendInterface $backend,
        ?callable $clock = null,
    ) {
        $this->clock = $clock === null
            ? static fn (): int => time()
            : \Closure::fromCallable($clock);
    }

    /**
     * {@inheritDoc}
     */
    public function getItem(string $key): CacheItemInterface
    {
        SimpleCache::assertValidKey($key);
        $entry = $this->backend->read($key);
        if ($entry === null) {
            return new CacheItem($key, null, false, $this->clock);
        }
        if ($entry->isExpired(($this->clock)())) {
            $this->backend->delete($key);

            return new CacheItem($key, null, false, $this->clock);
        }

        return new CacheItem($key, $entry->value, true, $this->clock, $entry->expiresAt);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<int, string> $keys
     *
     * @return iterable<string, CacheItemInterface>
     */
    public function getItems(array $keys = []): iterable
    {
        $items = [];
        foreach ($keys as $key) {
            $items[$key] = $this->getItem($key);
        }

        return $items;
    }

    /**
     * {@inheritDoc}
     */
    public function hasItem(string $key): bool
    {
        return $this->getItem($key)->isHit();
    }

    /**
     * {@inheritDoc}
     */
    public function clear(): bool
    {
        $this->deferred = [];

        return $this->backend->clear();
    }

    /**
     * {@inheritDoc}
     */
    public function deleteItem(string $key): bool
    {
        SimpleCache::assertValidKey($key);
        unset($this->deferred[$key]);

        return $this->backend->delete($key);
    }

    /**
     * {@inheritDoc}
     *
     * @param array<int, string> $keys
     */
    public function deleteItems(array $keys): bool
    {
        $ok = true;
        foreach ($keys as $key) {
            $ok = $this->deleteItem($key) && $ok;
        }

        return $ok;
    }

    /**
     * {@inheritDoc}
     */
    public function save(CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidCacheKeyException('CacheItemPool only saves CacheItem instances created by this pool.');
        }

        $key = $item->getKey();
        SimpleCache::assertValidKey($key);
        $expiresAt = $item->expiresAtTimestamp();
        if ($expiresAt !== null && $expiresAt <= ($this->clock)()) {
            return $this->backend->delete($key);
        }

        $this->backend->write($key, $item->rawValue(), $expiresAt);

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function saveDeferred(CacheItemInterface $item): bool
    {
        if (!$item instanceof CacheItem) {
            throw new InvalidCacheKeyException('CacheItemPool only defers CacheItem instances created by this pool.');
        }

        $this->deferred[$item->getKey()] = $item;

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function commit(): bool
    {
        $ok = true;
        foreach ($this->deferred as $item) {
            $ok = $this->save($item) && $ok;
        }
        $this->deferred = [];

        return $ok;
    }
}
