<?php

namespace Tests\Unit\Support;

use App\Support\StrictEnvironmentBoolean;
use PHPUnit\Framework\TestCase;

class StrictEnvironmentBooleanTest extends TestCase
{
    public function test_only_explicit_true_values_enable_and_all_other_values_fail_closed(): void
    {
        foreach ([true, 1, 'true', 'TRUE', '1', 'yes', 'YES', 'on', 'ON'] as $value) {
            self::assertTrue(StrictEnvironmentBoolean::parse($value));
        }

        foreach ([false, 0, 'false', 'FALSE', '0', 'no', 'NO', 'off', 'OFF', '', ' ', null, 'enabled', 'unexpected', 2, []] as $value) {
            self::assertFalse(StrictEnvironmentBoolean::parse($value));
        }
    }
}
