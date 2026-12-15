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
 * Swappable storage backend port shared by both {@see SimpleCache} (PSR-16) and {@see CacheItemPool} (PSR-6).
 *
 * Implementations MUST throw {@see CacheBackendException} when the backing store cannot be reached or read.
 */
interface CacheBackendInterface
{
    /**
     * Reads the stored entry for `$key`, or `null` when absent.
     *
     * @throws CacheBackendException on backend outage or corruption
     */
    public function read(string $key): ?CacheEntry;

    /**
     * Persists `$value` under `$key` with optional UTC epoch expiry `$expiresAt`.
     *
     * @throws CacheBackendException on backend outage
     */
    public function write(string $key, mixed $value, ?int $expiresAt): void;

    /**
     * Deletes `$key` from the backend, returning true on success.
     *
     * @throws CacheBackendException on backend outage
     */
    public function delete(string $key): bool;

    /**
     * Clears every entry in this backend, returning true on success.
     *
     * @throws CacheBackendException on backend outage
     */
    public function clear(): bool;
}
