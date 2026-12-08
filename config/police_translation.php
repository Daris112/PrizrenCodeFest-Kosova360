<?php

use App\Support\PoliceTranslationFeatureFlag;
use App\Support\StrictEnvironmentBoolean;

$translationEnabled = PoliceTranslationFeatureFlag::resolve(
    env('POLICE_REPORT_TRANSLATION_ENABLED'),
    env('POLICE_LOCAL_TRANSLATION_ENABLED'),
);

return [
    'enabled' => $translationEnabled,
    'openai_enabled' => StrictEnvironmentBoolean::parse(env('POLICE_OPENAI_TRANSLATION_ENABLED')),
    'supported_locales' => ['sq', 'sr', 'en', 'bs', 'tr'],
];
