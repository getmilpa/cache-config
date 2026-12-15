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
 * Durable JSON-encoded file directory {@see CacheBackendInterface} with atomic writes.
 *
 * Stores JSON-safe scalars and arrays without unsafe PHP `unserialize()` object gadgets.
 */
final readonly class FileCacheBackend implements CacheBackendInterface
{
    private string $directory;

    public function __construct(string $directory)
    {
        $trimmed = rtrim(trim($directory), '/');
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Cache directory cannot be empty.');
        }
        $this->directory = $trimmed;
    }

    /**
     * {@inheritDoc}
     */
    public function read(string $key): ?CacheEntry
    {
        $file = $this->fileFor($key);
        if (!is_file($file)) {
            return null;
        }
        $decoded = json_decode((string) file_get_contents($file), true);
        if (!\is_array($decoded) || !\array_key_exists('value', $decoded)) {
            throw new CacheBackendException(\sprintf('Corrupted cache entry for key "%s".', $key));
        }

        $expiresAt = $decoded['expires_at'] ?? null;
        if ($expiresAt !== null && !\is_int($expiresAt)) {
            throw new CacheBackendException(\sprintf('Corrupted expiry metadata for key "%s".', $key));
        }

        return new CacheEntry($decoded['value'], $expiresAt);
    }

    /**
     * {@inheritDoc}
     */
    public function write(string $key, mixed $value, ?int $expiresAt): void
    {
        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0o775, true);
        }
        try {
            $encoded = json_encode(['value' => $value, 'expires_at' => $expiresAt], \JSON_THROW_ON_ERROR);
        } catch (\JsonException $error) {
            throw new CacheBackendException('Cache value is not JSON-serializable: ' . $error->getMessage(), 0, $error);
        }

        $file = $this->fileFor($key);
        $tmp = $file . '.tmp.' . bin2hex(random_bytes(4));
        file_put_contents($tmp, $encoded, \LOCK_EX);
        rename($tmp, $file);
    }

    /**
     * {@inheritDoc}
     */
    public function delete(string $key): bool
    {
        $file = $this->fileFor($key);

        return !is_file($file) || @unlink($file);
    }

    /**
     * {@inheritDoc}
     */
    public function clear(): bool
    {
        if (!is_dir($this->directory)) {
            return true;
        }
        foreach (glob($this->directory . '/*.cache.json') ?: [] as $file) {
            @unlink($file);
        }

        return true;
    }

    /**
     * Maps any validated cache key to a deterministic flat filename under `$directory`.
     */
    private function fileFor(string $key): string
    {
        return $this->directory . '/' . hash('sha256', $key) . '.cache.json';
    }
}
