<?php

namespace App\Services\Language;

use App\Models\PoliceReport;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiGateway;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiRequest;
use App\Support\CommunityReportTranslationFields;
use App\Support\SupportedLocale;
use RuntimeException;

class TranslationService
{
    public function __construct(private AiAuthorizationService $authorization, private AiGateway $gateway) {}

    public function translateCommunityReportField(
        int $reportId,
        string $field,
        string $sourceText,
        string $sourceLocale,
        string $targetLocale,
    ): string {
        $sourceLocale = SupportedLocale::normalize($sourceLocale);
        $targetLocale = SupportedLocale::normalize($targetLocale);
        $this->assertEnabledTranslation($sourceText, $sourceLocale, $targetLocale);
        if (! CommunityReportTranslationFields::supports($field)) {
            throw new RuntimeException('Translation field is invalid.');
        }

        $payload = $this->authorization->forCommunityReportTranslation(
            $reportId,
            $field,
            $sourceLocale,
            $targetLocale,
            hash('sha256', $sourceText),
        );

        return $this->validatedTranslation($sourceText, $sourceLocale, $targetLocale, new AiRequest($payload));
    }

    public function translateCommunityResponse(
        int $responseId,
        string $sourceText,
        string $sourceLocale,
        string $targetLocale,
    ): string {
        $sourceLocale = SupportedLocale::normalize($sourceLocale);
        $targetLocale = SupportedLocale::normalize($targetLocale);
        $this->assertEnabledTranslation($sourceText, $sourceLocale, $targetLocale);
        $payload = $this->authorization->forCommunityResponseTranslation(
            $responseId,
            $sourceLocale,
            $targetLocale,
            hash('sha256', $sourceText),
        );

        return $this->validatedTranslation($sourceText, $sourceLocale, $targetLocale, new AiRequest($payload));
    }

    public function translatePoliceReportField(
        int $reportId,
        string $field,
        string $sourceLocale,
        string $targetLocale,
    ): string {
        $supportedLocales = (array) config('police_translation.supported_locales', []);
        $sourceLocale = SupportedLocale::normalize($sourceLocale) ?? '';
        $targetLocale = SupportedLocale::normalize($targetLocale) ?? '';
        if (! in_array($sourceLocale, $supportedLocales, true) || ! in_array($targetLocale, $supportedLocales, true)
            || $sourceLocale === $targetLocale || ! in_array($field, ['title', 'description', 'location_description', 'additional_context'], true)
            || ! (bool) config('police_translation.enabled') || ! (bool) config('police_translation.openai_enabled')) {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }

        $report = PoliceReport::query()->whereKey($reportId)
            ->where('report_type', PoliceReport::REPORT_TYPE_POLICE)
            ->first();
        $sourceText = $report === null ? '' : (string) $report->{$field};
        if ($report === null || trim($sourceText) === '') {
            throw new AiProviderException(AiFailureCategory::PolicyDenied);
        }
        $this->assertEnabledTranslation($sourceText, $sourceLocale, $targetLocale);

        $payload = $this->authorization->forPoliceReportTranslation(
            $reportId,
            $field,
            $sourceLocale,
            $targetLocale,
            hash('sha256', $sourceText),
        );

        return $this->validatedTranslation($sourceText, $sourceLocale, $targetLocale, new AiRequest($payload), true);
    }

    public function detectCommunityReportLocale(int $reportId, string $sourceHash): ?string
    {
        if (! config('ai.enabled') || ! config('ai.translation.enabled', true)) {
            throw new RuntimeException('Translation is disabled.');
        }

        $payload = $this->authorization->forCommunityReportLanguageDetection($reportId, $sourceHash);
        $response = $this->gateway->generate(new AiRequest($payload));
        $locale = SupportedLocale::normalize($response->structuredContent['locale'] ?? null);
        $confidence = $response->structuredContent['confidence'] ?? null;
        $minimumConfidence = (float) config('ai.translation.detection_confidence', 0.55);

        return SupportedLocale::contains($locale)
            && is_numeric($confidence) && (float) $confidence >= $minimumConfidence
            ? $locale
            : null;
    }

    private function assertEnabledTranslation(string $text, ?string $sourceLocale, ?string $targetLocale): void
    {
        if (! SupportedLocale::contains($sourceLocale) || ! SupportedLocale::contains($targetLocale) || $sourceLocale === $targetLocale) {
            throw new RuntimeException('Unsupported translation direction.');
        }
        if (! config('ai.enabled') || ! config('ai.translation.enabled', true)) {
            throw new RuntimeException('Translation is disabled.');
        }
        if (mb_strlen($text) > (int) config('ai.translation.max_input_length', 10000)) {
            throw new RuntimeException('Translation input is too long.');
        }
    }

    private function validatedTranslation(string $sourceText, string $sourceLocale, string $targetLocale, AiRequest $request, bool $strictSerbianScript = false): string
    {
        $response = $this->gateway->generate($request);
        $translation = $response->structuredContent['translation'] ?? null;
        $translation = is_string($translation) ? trim($translation) : '';
        if ($translation === '' || mb_strlen($translation) > (int) config('ai.translation.max_output_length', 20000)
            || ! $this->preservesCriticalTokens($sourceText, $translation)
            || ! $this->usesRequiredWritingSystem($translation, $targetLocale, $strictSerbianScript, $sourceText)
            || ($targetLocale === 'rom-x-kos' && $sourceLocale !== $targetLocale && $this->hasSameNormalizedText($sourceText, $translation))) {
            throw new AiProviderException(AiFailureCategory::InvalidResponse);
        }

        return $translation;
    }

    private function hasSameNormalizedText(string $sourceText, string $translation): bool
    {
        $normalize = static fn (string $text): string => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $text) ?? $text));

        return hash_equals($normalize($sourceText), $normalize($translation));
    }

    private function usesRequiredWritingSystem(
        string $translation,
        string $targetLocale,
        bool $strictSerbianScript = false,
        string $sourceText = '',
    ): bool {
        $text = $translation;
        if ($targetLocale === 'sr' && $strictSerbianScript) {
            foreach ($this->preservedLatinSourceTerms($sourceText) as $term) {
                $termPattern = '/(?<![\p{L}\p{N}])'.preg_quote($term, '/').'(?![\p{L}\p{N}])/iu';
                $text = preg_replace($termPattern, ' ', $text) ?? $text;
            }
        } else {
            $text = preg_replace(
                '/https?:\/\/[^\s<>]+|[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|\b[A-Z]{1,4}-\d{2,}-[A-Z0-9-]+\b/iu',
                '',
                $text,
            ) ?? $text;
        }
        preg_match_all('/\p{L}/u', $text, $letters);
        preg_match_all('/\p{Cyrillic}/u', $text, $cyrillic);
        preg_match_all('/\p{Latin}/u', $text, $latin);
        $letterCount = count($letters[0]);
        $cyrillicCount = count($cyrillic[0]);
        $latinCount = count($latin[0]);

        if ($targetLocale === 'sr') {
            if ($strictSerbianScript) {
                return $cyrillicCount > 0 && $letterCount > 0 && $cyrillicCount === $letterCount;
            }

            return $cyrillicCount > 0 && $letterCount > 0 && $cyrillicCount / $letterCount >= 0.8;
        }

        return $cyrillicCount === 0 && $latinCount === $letterCount;
    }

    /** @return list<string> */
    private function preservedLatinSourceTerms(string $sourceText): array
    {
        preg_match_all(
            '/https?:\/\/[^\s<>]+|[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|\b[A-Z]{1,4}-\d{2,}-[A-Z0-9-]+\b|\b\d+[A-Z]?(?:\s+(?:[A-Z][a-z]+|[A-Z]{2,})){1,5}\b|\b[A-Z]{2,}(?:[-\/][A-Z0-9]+)*\b|\b(?=[\p{Latin}\p{M}]*\p{Lu})[\p{Latin}][\p{Latin}\p{M}\p{N}]*\b|\b\p{Lu}\p{Ll}[\p{L}\p{M}-]*\b(?:\s+\b\p{Lu}\p{Ll}[\p{L}\p{M}-]*\b)*/u',
            $sourceText,
            $matches,
        );

        $terms = array_values(array_unique(array_filter($matches[0] ?? [], static fn (string $term): bool => trim($term) !== '')));
        usort($terms, static fn (string $left, string $right): int => mb_strlen($right) <=> mb_strlen($left));

        return $terms;
    }

    private function preservesCriticalTokens(string $source, string $translation): bool
    {
        preg_match_all('/https?:\/\/[^\s<>]+|[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}|\b[A-Z]{1,4}-\d{2,}-[A-Z0-9-]+\b/iu', $source, $matches);
        foreach ($matches[0] as $token) {
            if (! str_contains(mb_strtolower($translation), mb_strtolower($token))) {
                return false;
            }
        }

        preg_match_all('/\d+/u', $source, $sourceNumbers);
        preg_match_all('/\d+/u', $translation, $translationNumbers);
        $remainingTranslationNumbers = $translationNumbers[0];
        foreach ($sourceNumbers[0] as $sourceNumber) {
            $translationNumberIndex = array_search($sourceNumber, $remainingTranslationNumbers, true);
            if ($translationNumberIndex === false) {
                return false;
            }

            unset($remainingTranslationNumbers[$translationNumberIndex]);
        }

        return true;
    }
}
