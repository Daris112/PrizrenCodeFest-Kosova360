<?php

namespace App\Services\AI\Gateway;

final class AiAuthorizationSigningKey
{
    public static function isValid(mixed $key): bool
    {
        if (! is_string($key) || preg_match('/\A[a-fA-F0-9]{64,}\z/', $key) !== 1 || strlen($key) % 2 !== 0) {
            return false;
        }

        $normalizedKey = strtolower($key);
        if (preg_match('/\A(.{1,32})\1+\z/', $normalizedKey) === 1
            || count(array_unique(str_split($normalizedKey))) < 12) {
            return false;
        }

        return strlen((string) hex2bin($normalizedKey)) >= 32;
    }
}
