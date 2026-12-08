<?php

namespace App\Services\AI;

/**
 * Temporary, fail-closed boundary for every legacy AI execution path.
 */
final class LegacyAiOutboundShutdown
{
    public static function isAvailable(): bool
    {
        return config('ai.legacy_outbound_enabled', false) === true;
    }

    public static function assertOutboundAvailable(): void
    {
        if (! self::isAvailable()) {
            throw new LegacyAiOutboundDisabled;
        }
    }
}
