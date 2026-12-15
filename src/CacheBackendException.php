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

use Psr\Cache\CacheException as Psr6CacheException;
use Psr\SimpleCache\CacheException as Psr16CacheException;

/**
 * Propagated fail-closed when the underlying {@see CacheBackendInterface} is unavailable or corrupted,
 * guaranteeing a failing backend never silently serves stale values as fresh.
 */
final class CacheBackendException extends \RuntimeException implements Psr16CacheException, Psr6CacheException
{
}
