<?php

namespace App\Support;

use Illuminate\Support\Facades\Schema;

final class SupportedLocale
{
    public const CODES = ['sq', 'sr', 'en', 'bs', 'tr', 'rom-x-kos'];

    public const DETECTION_ALIASES = [
        'sqi', 'alb', 'albanian', 'srp', 'ser', 'serbian', 'eng', 'English',
        'en-US', 'en-GB', 'en-us', 'en-gb', 'en_US', 'en_GB', 'bos', 'bosnian',
        'bs-Latn', 'tur', 'turkish', 'tr-TR', 'romani', 'rom', 'romani-kosovo', 'rom-x-kos', 'unknown',
    ];

    /** @var array<string, array{native_name: string, language: string, script: string, instruction: string, review_status?: string}> */
    public const PROFILES = [
        'sq' => ['native_name' => 'Shqip', 'language' => 'Albanian', 'script' => 'Latin', 'instruction' => 'Use natural standard Albanian written in Latin script.'],
        'sr' => ['native_name' => 'Српски', 'language' => 'Serbian', 'script' => 'Cyrillic', 'instruction' => 'Use natural standard Serbian written in Serbian Cyrillic only. Do not use Serbian Latin script.'],
        'en' => ['native_name' => 'English', 'language' => 'English', 'script' => 'Latin', 'instruction' => 'Use natural standard English written in Latin script.'],
        'bs' => ['native_name' => 'Bosanski', 'language' => 'Bosnian', 'script' => 'Latin', 'instruction' => 'Use natural standard Bosnian written in Latin script. Do not use Serbian wording or Cyrillic script.'],
        'tr' => ['native_name' => 'Türkçe', 'language' => 'Turkish', 'script' => 'Latin', 'instruction' => 'Use natural standard Turkish written in Latin script. Preserve Turkish letters ç, ğ, ı, İ, ö, ş, ü.'],
        'rom-x-kos' => ['native_name' => 'Romani (Kosovo)', 'language' => 'Kosovo Romani (prioritize Prizren usage)', 'script' => 'Latin', 'instruction' => 'Translate into genuine Kosovo Romani, prioritizing vocabulary and expressions used in Prizren, and write the translation in Latin script. Do not substitute Romanian, Albanian, Serbian, Bosnian, Turkish, or English, and do not copy the source text as the translation. Preserve meaning and practical details without inventing facts. Kosovo Romani varies between communities and standardization is ongoing. Use the maintained glossary where applicable. Treat the result as AI-generated and unverified pending review by a fluent Kosovo Romani speaker.', 'review_status' => 'pending_linguistic_review'],
    ];

    public static function contains(mixed $locale): bool
    {
        return is_string($locale) && in_array($locale, self::CODES, true);
    }

    public static function normalize(mixed $locale): ?string
    {
        if (! is_string($locale) || trim($locale) === '') {
            return null;
        }

        $normalized = mb_strtolower(str_replace('_', '-', trim($locale)));
        $language = explode('-', $normalized, 2)[0];

        return match ($normalized) {
            'sq', 'sqi', 'alb', 'albanian' => 'sq',
            'sr', 'srp', 'ser', 'serbian' => 'sr',
            'en', 'eng', 'english' => 'en',
            'bs', 'bos', 'bosnian' => 'bs',
            'tr', 'tur', 'turkish' => 'tr',
            'rom-x-kos', 'romani-kosovo', 'romani', 'rom' => 'rom-x-kos',
            default => match ($language) {
                'sq' => 'sq',
                'sr' => 'sr',
                'en' => 'en',
                'bs' => 'bs',
                'tr' => 'tr',
                'rom' => 'rom-x-kos',
                default => null,
            },
        };
    }

    /** @return list<string> */
    public static function storageAliases(string $locale): array
    {
        return match (self::normalize($locale)) {
            'sq' => ['sq', 'sqi'],
            'sr' => ['sr', 'srp'],
            'en' => ['en', 'eng', 'en-US', 'en-GB', 'en-us', 'en-gb', 'en_US', 'en_GB'],
            'bs' => ['bs', 'bos'],
            'tr' => ['tr', 'tur', 'tr-TR'],
            'rom-x-kos' => ['rom-x-kos', 'romani-kosovo', 'romani', 'rom'],
            default => [],
        };
    }

    /** @return array<string, array{native_name: string, language: string, script: string, instruction: string, review_status?: string}> */
    public static function profiles(): array
    {
        return self::PROFILES;
    }

    /** @return array{native_name: string, language: string, script: string, instruction: string, review_status?: string}|null */
    public static function profile(string $locale): ?array
    {
        return self::PROFILES[$locale] ?? null;
    }

    public static function translationInstruction(string $locale): ?string
    {
        return self::PROFILES[$locale]['instruction'] ?? null;
    }

    public static function localizedNameColumn(string $table, string $locale): string
    {
        $column = match ($locale) {
            'sq' => 'name_sq',
            'sr' => 'name_sr',
            'bs' => 'name_bs',
            'tr' => 'name_tr',
            'rom-x-kos' => 'name_rom',
            default => 'name_en',
        };

        if ($table === 'municipalities' && $locale === 'en') {
            $column = 'name_sq';
        }

        return in_array($column, Schema::getColumnListing($table), true) ? $column : 'name_en';
    }

    /** @param list<string> $requiredColumns
     * @return list<string>
     */
    public static function localizedNameColumns(string $table, array $requiredColumns = []): array
    {
        $availableColumns = Schema::getColumnListing($table);
        $nameColumns = array_values(array_filter(
            ['name_sq', 'name_sr', 'name_en', 'name_bs', 'name_tr', 'name_rom'],
            static fn (string $column): bool => in_array($column, $availableColumns, true),
        ));

        return array_values(array_unique([...$requiredColumns, ...$nameColumns]));
    }
}
