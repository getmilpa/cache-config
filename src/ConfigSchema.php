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
 * Fail-closed configuration manifest schema validator.
 *
 * Rejects missing required keys, type mismatches, out-of-range numbers, unknown enum values,
 * and (by default) undeclared keys by throwing {@see ConfigValidationException} with every violation listed.
 */
final readonly class ConfigSchema
{
    /**
     * @param array<string, FieldRule> $fields
     */
    public function __construct(
        private array $fields,
        private bool $allowUnknownKeys = false,
    ) {
    }

    /**
     * Validates `$raw` against this schema and returns an immutable {@see ValidatedConfig}.
     *
     * @param array<string, mixed> $raw
     *
     * @throws ConfigValidationException when any field or unknown key violates the schema
     */
    public function validate(array $raw): ValidatedConfig
    {
        $violations = [];
        $resolved = [];

        if (!$this->allowUnknownKeys) {
            foreach (array_keys($raw) as $key) {
                if (!isset($this->fields[$key])) {
                    $violations[$key] = 'unknown configuration key';
                }
            }
        } else {
            foreach ($raw as $key => $value) {
                if (!isset($this->fields[$key])) {
                    $resolved[$key] = $value;
                }
            }
        }

        foreach ($this->fields as $name => $rule) {
            if (!\array_key_exists($name, $raw)) {
                if ($rule->hasDefault) {
                    $resolved[$name] = $rule->default;

                    continue;
                }
                if ($rule->required) {
                    $violations[$name] = 'missing required key';
                }

                continue;
            }

            $value = $raw[$name];
            $error = $this->checkValue($value, $rule);
            if ($error !== null) {
                $violations[$name] = $error;

                continue;
            }

            $resolved[$name] = $rule->type === 'float' && \is_int($value) ? (float) $value : $value;
        }

        if ($violations !== []) {
            throw new ConfigValidationException($violations);
        }

        return new ValidatedConfig($resolved);
    }

    /**
     * Checks a single supplied value against its {@see FieldRule}, returning an error string or `null`.
     */
    private function checkValue(mixed $value, FieldRule $rule): ?string
    {
        $typeOk = match ($rule->type) {
            'string' => \is_string($value),
            'int' => \is_int($value),
            'float' => \is_float($value) || \is_int($value),
            'bool' => \is_bool($value),
            'array' => \is_array($value),
        };

        if (!$typeOk) {
            return \sprintf('expected %s, got %s', $rule->type, get_debug_type($value));
        }

        if ($rule->nonEmpty) {
            if (\is_string($value) && trim($value) === '') {
                return 'must be a non-empty string';
            }
            if (\is_array($value) && $value === []) {
                return 'must be a non-empty array';
            }
        }

        if ($rule->enum !== null && !\in_array($value, $rule->enum, true)) {
            return 'must be one of: ' . implode(', ', array_map('strval', $rule->enum));
        }

        if ((\is_int($value) || \is_float($value)) && $rule->min !== null && $value < $rule->min) {
            return \sprintf('must be >= %s', (string) $rule->min);
        }

        if ((\is_int($value) || \is_float($value)) && $rule->max !== null && $value > $rule->max) {
            return \sprintf('must be <= %s', (string) $rule->max);
        }

        return null;
    }
}
