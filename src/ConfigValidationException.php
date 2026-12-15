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
 * Thrown fail-closed by {@see ConfigSchema::validate()} collecting every schema violation at once.
 */
final class ConfigValidationException extends \RuntimeException
{
    /**
     * @param array<string, string> $violations map of config key to human-readable failure reason
     */
    public function __construct(private readonly array $violations)
    {
        $summary = [];
        foreach ($violations as $key => $reason) {
            $summary[] = $key . ': ' . $reason;
        }

        parent::__construct('Configuration schema validation failed: ' . implode('; ', $summary));
    }

    /**
     * Returns every validation violation keyed by configuration field name.
     *
     * @return array<string, string>
     */
    public function violations(): array
    {
        return $this->violations;
    }
}
