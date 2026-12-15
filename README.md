<p align="center">
  <a href="https://github.com/getmilpa">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://raw.githubusercontent.com/getmilpa/core/main/art/lockup/milpa-lockup-v-color-dark.svg">
      <img src="https://raw.githubusercontent.com/getmilpa/core/main/art/lockup/milpa-lockup-v-color-light.svg" alt="Milpa" width="300">
    </picture>
  </a>
</p>

# Milpa Cache & Config

> Opt-in **PSR-16 and PSR-6 cache adapters** over swappable backends plus **fail-closed typed configuration schema validation** — expired entries are evicted immediately, backend outages fail closed instead of serving stale as fresh, PHPStan Level 8 clean.

[![CI](https://github.com/getmilpa/cache-config/actions/workflows/ci.yml/badge.svg)](https://github.com/getmilpa/cache-config/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/milpa/cache-config.svg)](https://packagist.org/packages/milpa/cache-config)
[![PHP](https://img.shields.io/badge/php-%E2%89%A5%208.3-777bb4.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-Apache--2.0-blue.svg)](LICENSE)
[![Docs](https://img.shields.io/badge/docs-API%20reference-blue.svg)](https://getmilpa.github.io/cache-config/)

## Install

```bash
composer require milpa/cache-config
```

Or via Milpa's governed capability path:

```bash
php bin/coa capabilities:enable cache-config --sign
```

## Quick Start

### 1. Swappable PSR-16 & PSR-6 Cache

```php
use Milpa\CacheConfig\CacheItemPool;
use Milpa\CacheConfig\FileCacheBackend;
use Milpa\CacheConfig\SimpleCache;

$backend = new FileCacheBackend('var/cache');

$psr16 = new SimpleCache($backend);
$psr16->set('catalog_version', '42', ttl: 60);

$psr6 = new CacheItemPool($backend);
$item = $psr6->getItem('catalog_version');
```

### 2. Fail-Closed Config Schema Validation

```php
use Milpa\CacheConfig\ConfigSchema;
use Milpa\CacheConfig\FieldRule;

$schema = new ConfigSchema([
    'driver' => FieldRule::string(enum: ['array', 'file']),
    'ttl_seconds' => FieldRule::int(required: false, default: 60, min: 1, max: 86400),
    'strict' => FieldRule::bool(required: false, default: true),
]);

$config = $schema->validate(['driver' => 'file']);
$ttl = $config->int('ttl_seconds');
```

## Public API

| Class or Interface | Role |
| --- | --- |
| `Milpa\CacheConfig\CacheBackendInterface` | Swappable storage backend port shared by PSR-16 and PSR-6 adapters |
| `Milpa\CacheConfig\ArrayCacheBackend` / `FileCacheBackend` | In-memory and atomic JSON file cache backends |
| `Milpa\CacheConfig\SimpleCache` | PSR-16 `CacheInterface` adapter with deterministic expiry and fail-closed errors |
| `Milpa\CacheConfig\CacheItemPool` / `CacheItem` | PSR-6 `CacheItemPoolInterface` and `CacheItemInterface` over the same backend |
| `Milpa\CacheConfig\ConfigSchema` / `FieldRule` | Fail-closed configuration manifest validator collecting every violation |
| `Milpa\CacheConfig\ValidatedConfig` | Immutable typed accessor view over validated configuration |
| `Milpa\CacheConfig\ConfigValidationException` | Aggregate validation error exposing `violations()` |
| `Milpa\CacheConfig\CacheBackendException` | Fail-closed backend outage error (never serves stale as fresh) |
| `Milpa\CacheConfig\InvalidCacheKeyException` | PSR-16 and PSR-6 invalid key exception for reserved characters |

## License

Apache-2.0 — see [LICENSE](LICENSE).

Milpa is designed, built, and maintained by **[Rodrigo Vicente - TeamX Agency](https://teamx.agency/?utm_source=github&utm_medium=readme&utm_campaign=milpa&utm_content=cache-config)**.
