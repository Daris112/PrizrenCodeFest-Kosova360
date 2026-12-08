<?php

namespace App\Services\AI\Gateway;

final class AiModelResolver
{
    private const OPERATION_MODEL_KEYS = [
        'civic_assistant_chat' => 'civic_assistant_chat',
        'reporting_insights' => 'reporting_insights',
        'language_translation' => 'language_translation',
        'police_report_translation' => 'police_report_translation',
        'community_duplicate_detection' => 'community_duplicate_detection',
    ];

    public function resolve(string $operation): string
    {
        $modelKey = self::OPERATION_MODEL_KEYS[$operation] ?? null;
        if ($modelKey === null) {
            throw new AiProviderException(AiFailureCategory::Configuration);
        }

        $configuredModel = config("ai.models.operations.{$modelKey}");
        $fallbackModel = config('ai.models.global_fallback');
        $model = is_string($configuredModel) && trim($configuredModel) !== ''
            ? trim($configuredModel)
            : (is_string($fallbackModel) ? trim($fallbackModel) : '');
        $supportedModels = config('ai.models.supported', []);

        if ($model === '' || ! is_array($supportedModels) || ! in_array($model, $supportedModels, true)) {
            throw new AiProviderException(AiFailureCategory::Configuration);
        }

        return $model;
    }
}
