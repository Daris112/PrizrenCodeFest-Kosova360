<?php

namespace Tests\Unit\Services\AI\Gateway;

use App\Services\AI\Gateway\AiAuthorizationSigningKey;
use PHPUnit\Framework\TestCase;

class AiAuthorizationSigningKeyTest extends TestCase
{
    public function test_accepts_a_high_entropy_hex_encoded_key_with_at_least_32_random_bytes(): void
    {
        self::assertTrue(AiAuthorizationSigningKey::isValid(hash('sha256', 'fixed unit test key material')));
    }

    public function test_rejects_placeholders_repeated_patterns_whitespace_and_short_keys(): void
    {
        foreach ([
            null,
            '',
            'replace-me',
            str_repeat(' ', 64),
            str_repeat('a', 64),
            str_repeat('0123456789abcdef', 4),
            '0123456789abcdef0123456789abcdef',
        ] as $key) {
            self::assertFalse(AiAuthorizationSigningKey::isValid($key));
        }
    }
}
