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

use Psr\SimpleCache\CacheInterface;

/**
 * PSR-16 Simple Cache adapter over any swappable {@see CacheBackendInterface}.
 *
 * Expired entries are evicted immediately and never returned as hits; backend failures throw
 * {@see CacheBackendException} fail-closed instead of serving stale values as fresh.
 */
final readonly class SimpleCache implements CacheInterface
{
    /** @var (\Closure(): int)|null */
    private ?\Closure $clock;

    /**
     * @param (callable(): int)|null $clock optional deterministic UTC epoch clock
     */
    public function __construct(
        private CacheBackendInterface $backend,
        ?callable $clock = null,
    ) {
        $this->clock = $clock === null ? null : \Closure::fromCallable($clock);
    }

    /**
     * Validates a PSR-16/PSR-6 cache key against reserved characters (`{}()/\@:`).
     *
     * @throws InvalidCacheKeyException when `$key` is empty or contains reserved characters
     */
    public static function assertValidKey(string $key): void
    {
        if ($key === '' || preg_match('/[{}()\/\\\\@:]/', $key) === 1) {
            throw new InvalidCacheKeyException(\sprintf('Invalid cache key "%s".', $key));
        }
    }

    /**
     * Converts a PSR-16 TTL (`int`, `\DateInterval`, or `null`) into a UTC epoch expiry timestamp.
     */
    public static function resolveExpiresAt(int|\DateInterval|null $ttl, int $now): ?int
    {
        if ($ttl === null) {
            return null;
        }
        if (\is_int($ttl)) {
            return $now + $ttl;
        }
        $base = (new \DateTimeImmutable('@' . $now));

        return $base->add($ttl)->getTimestamp();
    }

    /**
     * {@inheritDoc}
     *
     * @throws InvalidCacheKeyException
     * @throws CacheBackendException
     */
    public function get(string $key, mixed $default = null): mixed
    {
        self::assertValidKey($key);
        $entry = $this->readFresh($key);

        return $entry === null ? $default : $entry->value;
    }

    /**
     * {@inheritDoc}
     */
    public function set(string $key, mixed $value, int|\DateInterval|null $ttl = null): bool
    {
        self::assertValidKey($key);
        $now = $this->now();
        $expiresAt = self::resolveExpiresAt($ttl, $now);
        if ($expiresAt !== null && $expiresAt <= $now) {
            return $this->backend->delete($key);
        }

        $this->backend->write($key, $value, $expiresAt);

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function delete(string $key): bool
    {
        self::assertValidKey($key);

        return $this->backend->delete($key);
    }

    /**
     * {@inheritDoc}
     */
    public function clear(): bool
    {
        return $this->backend->clear();
    }

    /**
     * {@inheritDoc}
     *
     * @return iterable<string, mixed>
     */
    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $results = [];
        foreach ($keys as $key) {
            self::assertValidKey($key);
            $results[$key] = $this->get($key, $default);
        }

        return $results;
    }

    /**
     * {@inheritDoc}
     *
     * @param iterable<mixed, mixed> $values
     */
    public function setMultiple(iterable $values, int|\DateInterval|null $ttl = null): bool
    {
        $ok = true;
        foreach ($values as $key => $value) {
            if (!\is_string($key)) {
                throw new InvalidCacheKeyException('Cache keys passed to setMultiple() must be strings.');
            }
            $ok = $this->set($key, $value, $ttl) && $ok;
        }

        return $ok;
    }

    /**
     * {@inheritDoc}
     */
    public function deleteMultiple(iterable $keys): bool
    {
        $ok = true;
        foreach ($keys as $key) {
            $ok = $this->delete($key) && $ok;
        }

        return $ok;
    }

    /**
     * {@inheritDoc}
     */
    public function has(string $key): bool
    {
        self::assertValidKey($key);

        return $this->readFresh($key) !== null;
    }

    /**
     * Reads an entry from the backend, evicting expired items and never swallowing backend exceptions.
     */
    private function readFresh(string $key): ?CacheEntry
    {
        $entry = $this->backend->read($key);
        if ($entry === null) {
            return null;
        }
        if ($entry->isExpired($this->now())) {
            $this->backend->delete($key);

            return null;
        }

        return $entry;
    }

    private function now(): int
    {
        return $this->clock !== null ? ($this->clock)() : time();
    }
}
