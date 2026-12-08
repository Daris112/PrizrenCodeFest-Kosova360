<?php

use App\Services\AI\Gateway\AiAuthorizationContext;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\Gateway\AiRequestIntegrity;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$application = require dirname(__DIR__, 2).'/bootstrap/app.php';
$application->make(Kernel::class)->bootstrap();

$redisHost = getenv('AI_QUOTA_TEST_REDIS_HOST');
$redisPort = getenv('AI_QUOTA_TEST_REDIS_PORT');
$redisDatabase = getenv('AI_QUOTA_TEST_REDIS_DB');
$cachePrefix = getenv('AI_QUOTA_TEST_PREFIX');
$generation = getenv('AI_QUOTA_TEST_GENERATION');
$signingKey = getenv('AI_QUOTA_TEST_SIGNING_KEY');

if (getenv('AI_QUOTA_LEDGER_TEST_REDIS') !== '1'
    || getenv('AI_QUOTA_TEST_REDIS_DISPOSABLE') !== '1'
    || ! is_string($redisHost) || $redisHost === ''
    || ! is_string($redisPort) || ! ctype_digit($redisPort) || (int) $redisPort < 1 || (int) $redisPort > 65535
    || ! is_string($redisDatabase) || ! ctype_digit($redisDatabase) || (int) $redisDatabase < 1
    || ! is_string($cachePrefix) || ! str_starts_with($cachePrefix, 'quota-ledger-test-')) {
    exit(3);
}

foreach (['default', 'cache'] as $configuredConnection) {
    $configuredRedis = config("database.redis.{$configuredConnection}", []);
    if (is_array($configuredRedis)
        && strtolower((string) ($configuredRedis['host'] ?? '')) === strtolower($redisHost)
        && (int) ($configuredRedis['port'] ?? 0) === (int) $redisPort
        && (int) ($configuredRedis['database'] ?? 0) === (int) $redisDatabase) {
        exit(3);
    }
}

config([
    'cache.default' => 'redis',
    'cache.prefix' => $cachePrefix,
    'cache.stores.redis.connection' => 'ai_quota_test',
    'database.redis.ai_quota_test' => [
        'url' => null,
        'host' => $redisHost,
        'username' => getenv('AI_QUOTA_TEST_REDIS_USERNAME') ?: null,
        'password' => getenv('AI_QUOTA_TEST_REDIS_PASSWORD') ?: null,
        'port' => $redisPort,
        'database' => $redisDatabase,
        'max_retries' => 0,
    ],
    'ai.quota_ledger_generation' => $generation,
    'ai.quota_ledger_provisioned' => true,
    'ai.quota_rollback_risk_accepted' => true,
    'ai.authorization.signing_key' => $signingKey,
    'ai.limits.requests_per_minute' => 1,
    'ai.limits.daily_requests' => 100,
    'ai.features.insights.requests_per_minute' => 1,
    'ai.features.insights.daily_requests' => 100,
]);

app('cache')->purge('redis');
$cache = Cache::store('redis');
$deadline = microtime(true) + 15;
while (! $cache->get('quota-concurrency-start')) {
    if (microtime(true) >= $deadline) {
        exit(2);
    }
    usleep(1000);
}

$claims = [
    'feature' => 'insights',
    'operation' => 'reporting_insights',
    'execution_kind' => 'authenticated_user',
    'actor_type' => 'authenticated_user',
    'actor_id' => '5',
    'subject_ids' => [],
    'municipality_id' => null,
    'operation_parameters' => ['period_days' => 30],
    'consent_evidence_hash' => hash('sha256', 'quota concurrency test evidence'),
    'issued_at' => time(),
    'expires_at' => time() + 60,
    'nonce' => (string) Str::uuid(),
    'payload_hash' => str_repeat('a', 64),
];
$signature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), $signingKey);
$context = AiAuthorizationContext::fromSignedClaims($claims, $signature);

try {
    app(AiQuotaLimiter::class)->consume($context);
    fwrite(STDOUT, "reserved\n");
} catch (AiProviderException) {
    fwrite(STDOUT, "rejected\n");
}
