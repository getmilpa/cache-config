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

/**
 * PSR-6 cache item returned by {@see CacheItemPool}.
 */
final class CacheItem implements CacheItemInterface
{
    private ?int $expiresAt = null;

    /**
     * @param \Closure(): int $clock
     */
    public function __construct(
        private readonly string $key,
        private mixed $value,
        private readonly bool $hit,
        private readonly \Closure $clock,
        ?int $expiresAt = null,
    ) {
        $this->expiresAt = $expiresAt;
    }

    /**
     * {@inheritDoc}
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * {@inheritDoc}
     */
    public function get(): mixed
    {
        return $this->hit ? $this->value : null;
    }

    /**
     * {@inheritDoc}
     */
    public function isHit(): bool
    {
        return $this->hit;
    }

    /**
     * {@inheritDoc}
     */
    public function set(mixed $value): static
    {
        $this->value = $value;

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function expiresAt(?\DateTimeInterface $expiration): static
    {
        $this->expiresAt = $expiration?->getTimestamp();

        return $this;
    }

    /**
     * {@inheritDoc}
     */
    public function expiresAfter(int|\DateInterval|null $time): static
    {
        $this->expiresAt = SimpleCache::resolveExpiresAt($time, ($this->clock)());

        return $this;
    }

    /**
     * Returns the raw value to persist when saved into {@see CacheItemPool}.
     */
    public function rawValue(): mixed
    {
        return $this->value;
    }

    /**
     * Returns the resolved UTC epoch expiry timestamp, or `null` for no expiration.
     */
    public function expiresAtTimestamp(): ?int
    {
        return $this->expiresAt;
    }
}
