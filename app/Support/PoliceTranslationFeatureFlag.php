<?php

namespace App\Support;

final class PoliceTranslationFeatureFlag
{
    public static function resolve(mixed $preferredValue, mixed $legacyValue): bool
    {
        return StrictEnvironmentBoolean::parse($preferredValue ?? $legacyValue);
    }
}
