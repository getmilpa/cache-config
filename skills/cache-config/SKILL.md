---
name: cache-config
description: Wire swappable PSR-16/PSR-6 cache backends and fail-closed typed configuration schema validation using milpa/cache-config.
---

# Using `milpa/cache-config`

`milpa/cache-config` provides PSR-16 (`SimpleCache`) and PSR-6 (`CacheItemPool`) adapters over one swappable `CacheBackendInterface`, paired with fail-closed `ConfigSchema` validation.

## Core Pattern

1. Pick or inject a `Milpa\CacheConfig\CacheBackendInterface` (`ArrayCacheBackend`, `FileCacheBackend`, or a custom backend).
2. Wrap it in `Milpa\CacheConfig\SimpleCache` (PSR-16) or `Milpa\CacheConfig\CacheItemPool` (PSR-6).
3. Validate configuration manifests at boot via `Milpa\CacheConfig\ConfigSchema` + `FieldRule::string/int/float/bool/array()`, producing an immutable `ValidatedConfig`.

## Invariants

- Invalid or unknown config keys fail closed with `ConfigValidationException` listing every violation.
- Expired entries are evicted on read and return cache misses.
- Backend outages throw `CacheBackendException` fail-closed and never serve stale entries as fresh.
- Keys containing PSR reserved characters (`{}()/\@:`) throw `InvalidCacheKeyException`.
