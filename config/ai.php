<?php

use App\Support\PoliceTranslationFeatureFlag;
use App\Support\StrictEnvironmentBoolean;

$policeTranslationEnabled = PoliceTranslationFeatureFlag::resolve(
    env('POLICE_REPORT_TRANSLATION_ENABLED'),
    env('POLICE_LOCAL_TRANSLATION_ENABLED'),
);
$policeOpenAiTranslationEnabled = StrictEnvironmentBoolean::parse(env('POLICE_OPENAI_TRANSLATION_ENABLED'));

return [
    'enabled' => (bool) env('AI_ENABLED', true),
    'provider' => 'openai',
    // Keep legacy feature callers unable to send until they migrate to the gateway.
    'legacy_outbound_enabled' => false,

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'connect_timeout' => (int) env('OPENAI_CONNECT_TIMEOUT', 5),
        'request_timeout' => (int) env('OPENAI_REQUEST_TIMEOUT', env('AI_REQUEST_TIMEOUT', 60)),
    ],

    'models' => [
        'global_fallback' => env('OPENAI_MODEL', 'gpt-6.2-sol'),
        'supported' => ['gpt-6.2-sol', 'gpt-6-luna'],
        'operations' => [
            'civic_assistant_chat' => env('AI_MODEL_CIVIC_ASSISTANT_CHAT', 'gpt-6.2-sol'),
            'reporting_insights' => env('AI_MODEL_REPORTING_INSIGHTS', 'gpt-6.2-sol'),
            'language_translation' => env('AI_MODEL_LANGUAGE_TRANSLATION', 'gpt-6-luna'),
            'police_report_translation' => env('AI_MODEL_POLICE_REPORT_TRANSLATION', env('AI_MODEL_LANGUAGE_TRANSLATION', 'gpt-6-luna')),
            'community_duplicate_detection' => env('AI_MODEL_COMMUNITY_DUPLICATE_DETECTION', 'gpt-6-luna'),
        ],
    ],

    'authorization' => [
        'signing_key' => env('AI_AUTHORIZATION_SIGNING_KEY'),
    ],

    // Set to an operator-managed UUID before explicitly provisioning the Redis quota ledger.
    'quota_ledger_generation' => env('AI_QUOTA_LEDGER_GENERATION'),
    // Remains false until an operator provisions the ledger and confirms deployment state.
    'quota_ledger_provisioned' => StrictEnvironmentBoolean::parse(env('AI_QUOTA_LEDGER_PROVISIONED')),
    // No independent rollback authority is configured; keep gateway quota use disabled by default.
    'quota_rollback_risk_accepted' => StrictEnvironmentBoolean::parse(env('AI_QUOTA_ROLLBACK_RISK_ACCEPTED')),

    'gateway' => [
        'connect_timeout' => (int) env('OPENAI_CONNECT_TIMEOUT', 5),
        'attempt_timeout' => (int) env('OPENAI_REQUEST_TIMEOUT', env('AI_REQUEST_TIMEOUT', 60)),
        'total_timeout' => (int) env('AI_TOTAL_TIMEOUT', 55),
        'max_retries' => (int) env('AI_MAX_RETRIES', 1),
        'retry_base_delay_ms' => (int) env('AI_RETRY_BASE_DELAY_MS', 500),
        'retry_max_delay_ms' => (int) env('AI_RETRY_MAX_DELAY_MS', 3000),
        'max_input_characters' => (int) env('AI_MAX_INPUT_CHARACTERS', 50000),
        'max_output_tokens' => (int) env('AI_MAX_OUTPUT_TOKENS', 900),
        'max_output_characters' => (int) env('AI_MAX_OUTPUT_CHARACTERS', 20000),
        // Operations are enabled only after their authorization and privacy checks are implemented.
        'enabled_operations' => [
            'civic_assistant_chat',
            'reporting_insights',
            'language_translation',
            'community_duplicate_detection',
            ...($policeTranslationEnabled && $policeOpenAiTranslationEnabled
                ? ['police_report_translation']
                : []),
        ],
        'safe_telemetry' => true,
    ],

    'limits' => [
        'requests_per_minute' => (int) env('AI_MAX_REQUESTS_PER_MINUTE', 10),
        'daily_requests' => (int) env('AI_MAX_DAILY_REQUESTS', 100),
    ],

    'retention_minutes' => (int) env('AI_CONVERSATION_RETENTION_MINUTES', 120),
    'translation' => [
        'enabled' => (bool) env('AI_TRANSLATION_ENABLED', true),
        'supported_locales' => ['sq', 'sr', 'en', 'bs', 'tr', 'rom-x-kos'],
        'detection_confidence' => (float) env('AI_TRANSLATION_DETECTION_CONFIDENCE', 0.55),
        'max_input_length' => (int) env('AI_TRANSLATION_MAX_INPUT_LENGTH', 10000),
        'max_output_length' => (int) env('AI_TRANSLATION_MAX_OUTPUT_LENGTH', 20000),
    ],
    'features' => [
        // Global quotas cap all AI traffic; each feature quota caps one signed actor. Both must pass.
        'assistant' => [
            'requests_per_minute' => 10,
            'daily_requests' => 100,
            'max_input_characters' => 50000,
            'max_output_tokens' => 900,
            'max_output_characters' => 8000,
            'max_retries' => 0,
        ],
        'language_intelligence' => [
            'requests_per_minute' => 10,
            'daily_requests' => 100,
            'max_input_characters' => 12000,
            'max_output_tokens' => 900,
            'max_output_characters' => 20000,
            'max_retries' => 0,
        ],
        'duplicate_detection' => [
            'requests_per_minute' => 10,
            'daily_requests' => 100,
            'max_input_characters' => 20000,
            'max_output_tokens' => 200,
            'max_output_characters' => 4000,
            'max_retries' => 0,
        ],
        'insights' => [
            'requests_per_minute' => 5,
            'daily_requests' => 100,
            'max_input_characters' => 12000,
            'max_output_tokens' => 500,
            'max_output_characters' => 2000,
        ],
    ],
];
