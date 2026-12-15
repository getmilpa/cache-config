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
 * Immutable typed view over a configuration array that passed {@see ConfigSchema::validate()}.
 */
final readonly class ValidatedConfig
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(private array $values)
    {
    }

    /**
     * Returns the raw validated value for `$key`, failing closed when `$key` is absent.
     */
    public function get(string $key): mixed
    {
        if (!\array_key_exists($key, $this->values)) {
            throw new \OutOfBoundsException(\sprintf('Config key "%s" is not present in validated config.', $key));
        }

        return $this->values[$key];
    }

    /**
     * Returns a validated string value.
     */
    public function string(string $key): string
    {
        $val = $this->get($key);
        if (!\is_string($val)) {
            throw new \UnexpectedValueException(\sprintf('Config key "%s" is not a string.', $key));
        }

        return $val;
    }

    /**
     * Returns a validated integer value.
     */
    public function int(string $key): int
    {
        $val = $this->get($key);
        if (!\is_int($val)) {
            throw new \UnexpectedValueException(\sprintf('Config key "%s" is not an int.', $key));
        }

        return $val;
    }

    /**
     * Returns a validated float value.
     */
    public function float(string $key): float
    {
        $val = $this->get($key);
        if (!\is_float($val) && !\is_int($val)) {
            throw new \UnexpectedValueException(\sprintf('Config key "%s" is not a float.', $key));
        }

        return (float) $val;
    }

    /**
     * Returns a validated boolean value.
     */
    public function bool(string $key): bool
    {
        $val = $this->get($key);
        if (!\is_bool($val)) {
            throw new \UnexpectedValueException(\sprintf('Config key "%s" is not a bool.', $key));
        }

        return $val;
    }

    /**
     * Returns a validated array value.
     *
     * @return array<int|string, mixed>
     */
    public function array(string $key): array
    {
        $val = $this->get($key);
        if (!\is_array($val)) {
            throw new \UnexpectedValueException(\sprintf('Config key "%s" is not an array.', $key));
        }

        return $val;
    }

    /**
     * Returns all validated configuration entries.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return $this->values;
    }
}
