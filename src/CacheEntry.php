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
 * Immutable cached payload paired with its optional UTC epoch expiration timestamp.
 */
final readonly class CacheEntry
{
    public function __construct(
        public mixed $value,
        public ?int $expiresAt,
    ) {
    }

    /**
     * True when this entry has an expiration timestamp at or before `$now`.
     */
    public function isExpired(int $now): bool
    {
        return $this->expiresAt !== null && $now >= $this->expiresAt;
    }
}
