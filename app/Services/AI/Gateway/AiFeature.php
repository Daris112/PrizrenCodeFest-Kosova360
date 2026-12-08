<?php

namespace App\Services\AI\Gateway;

enum AiFeature: string
{
    case Assistant = 'assistant';
    case LanguageIntelligence = 'language_intelligence';
    case DuplicateDetection = 'duplicate_detection';
    case Insights = 'insights';
}
