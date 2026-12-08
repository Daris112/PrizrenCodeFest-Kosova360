<?php

namespace App\Support;

final class StrictEnvironmentBoolean
{
    public static function parse(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value === 1;
        }

        if (! is_string($value)) {
            return false;
        }

        return match (strtolower(trim($value))) {
            'true', '1', 'yes', 'on' => true,
            default => false,
        };
    }
}
