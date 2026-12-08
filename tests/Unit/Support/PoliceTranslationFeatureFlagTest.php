<?php

namespace Tests\Unit\Support;

use App\Support\PoliceTranslationFeatureFlag;
use PHPUnit\Framework\TestCase;

class PoliceTranslationFeatureFlagTest extends TestCase
{
    public function test_new_master_flag_takes_precedence_over_the_legacy_local_flag(): void
    {
        self::assertFalse(PoliceTranslationFeatureFlag::resolve('false', 'true'));
        self::assertTrue(PoliceTranslationFeatureFlag::resolve('true', 'false'));
    }

    public function test_legacy_local_flag_is_used_when_the_new_master_flag_is_unset(): void
    {
        self::assertTrue(PoliceTranslationFeatureFlag::resolve(null, 'true'));
        self::assertFalse(PoliceTranslationFeatureFlag::resolve(null, null));
    }

    public function test_invalid_master_values_fail_closed_instead_of_falling_back(): void
    {
        self::assertFalse(PoliceTranslationFeatureFlag::resolve('enabled', 'true'));
    }
}
