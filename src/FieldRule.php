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
 * Declarative validation rule for one configuration field evaluated by {@see ConfigSchema}.
 */
final readonly class FieldRule
{
    /**
     * @param 'string'|'int'|'float'|'bool'|'array' $type
     * @param list<string|int>|null                 $enum
     */
    public function __construct(
        public string $type,
        public bool $required = true,
        public mixed $default = null,
        public bool $hasDefault = false,
        public ?array $enum = null,
        public int|float|null $min = null,
        public int|float|null $max = null,
        public bool $nonEmpty = false,
    ) {
    }

    /**
     * String field rule with optional non-empty check, enum whitelist, and default value.
     *
     * @param list<string>|null $enum
     */
    public static function string(
        bool $required = true,
        ?string $default = null,
        ?array $enum = null,
        bool $nonEmpty = false,
    ): self {
        return new self('string', $required, $default, $default !== null, $enum, null, null, $nonEmpty);
    }

    /**
     * Integer field rule with optional inclusive bounds, enum whitelist, and default value.
     *
     * @param list<int>|null $enum
     */
    public static function int(
        bool $required = true,
        ?int $default = null,
        ?int $min = null,
        ?int $max = null,
        ?array $enum = null,
    ): self {
        return new self('int', $required, $default, $default !== null, $enum, $min, $max);
    }

    /**
     * Float (or int-promoted numeric) field rule with optional inclusive bounds and default value.
     */
    public static function float(
        bool $required = true,
        ?float $default = null,
        int|float|null $min = null,
        int|float|null $max = null,
    ): self {
        return new self('float', $required, $default, $default !== null, null, $min, $max);
    }

    /**
     * Strict boolean field rule with optional default value.
     */
    public static function bool(bool $required = true, ?bool $default = null): self
    {
        return new self('bool', $required, $default, $default !== null);
    }

    /**
     * Array field rule with optional non-empty check and default value.
     *
     * @param array<int|string, mixed>|null $default
     */
    public static function array(bool $required = true, ?array $default = null, bool $nonEmpty = false): self
    {
        return new self('array', $required, $default, $default !== null, null, null, null, $nonEmpty);
    }
}
