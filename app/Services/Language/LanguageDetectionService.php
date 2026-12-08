<?php

namespace App\Services\Language;

class LanguageDetectionService
{
    public function __construct(private TranslationService $translations) {}

    public function detectCommunityReport(int $reportId, string $sourceHash): ?string
    {
        return $this->translations->detectCommunityReportLocale($reportId, $sourceHash);
    }
}
