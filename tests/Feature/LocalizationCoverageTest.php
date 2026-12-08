<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class LocalizationCoverageTest extends TestCase
{
    public function test_catalog_audit_checks_all_supported_locales_and_serbian_script(): void
    {
        Artisan::call('localization:audit');
        $output = Artisan::output();

        foreach (['sq:', 'sr:', 'en:', 'bs:', 'tr:'] as $locale) {
            self::assertStringContainsString($locale, $output);
        }

        self::assertStringContainsString('Serbian Latin candidate(s)', $output);
        self::assertStringContainsString('0 Serbian Latin candidate(s)', $output);
        self::assertStringContainsString('Blade hardcoded-text candidates:', $output);
    }

    public function test_serbian_script_conversion_is_idempotent_after_catalog_repair(): void
    {
        Artisan::call('localization:serbian-cyrillic');

        self::assertStringContainsString('Dry run found 0 Serbian catalog(s)', Artisan::output());
    }
}
