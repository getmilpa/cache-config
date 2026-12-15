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

/**
 * Fast in-memory {@see CacheBackendInterface} for tests and request-scoped or process-local caches.
 */
final class ArrayCacheBackend implements CacheBackendInterface
{
    /** @var array<string, CacheEntry> */
    private array $entries = [];

    /**
     * {@inheritDoc}
     */
    public function read(string $key): ?CacheEntry
    {
        return $this->entries[$key] ?? null;
    }

    /**
     * {@inheritDoc}
     */
    public function write(string $key, mixed $value, ?int $expiresAt): void
    {
        $this->entries[$key] = new CacheEntry($value, $expiresAt);
    }

    /**
     * {@inheritDoc}
     */
    public function delete(string $key): bool
    {
        unset($this->entries[$key]);

        return true;
    }

    /**
     * {@inheritDoc}
     */
    public function clear(): bool
    {
        $this->entries = [];

        return true;
    }
}
