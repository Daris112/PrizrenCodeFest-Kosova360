<?php

namespace App\Jobs;

use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\Language\TranslationService;

class TranslatePoliceReportField
{
    public function __construct(
        public int $reportId,
        public string $field,
        public string $sourceLocale,
        public string $targetLocale,
    ) {}

    public function handle(TranslationService $translations, AiExecutionIdentityRegistry $identities): string
    {
        return $identities->withinPoliceTranslationJob(
            $this,
            fn (): string => $translations->translatePoliceReportField(
                $this->reportId,
                $this->field,
                $this->sourceLocale,
                $this->targetLocale,
            ),
        );
    }
}
