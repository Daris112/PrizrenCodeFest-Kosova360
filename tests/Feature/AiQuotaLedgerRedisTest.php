<?php

namespace Tests\Feature;

use App\Services\AI\Gateway\AiAuthorizationContext;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\Gateway\AiRequestIntegrity;
use Illuminate\Cache\RedisStore;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class AiQuotaLedgerRedisTest extends TestCase
{
    private AiQuotaLimiter $limiter;

    protected function setUp(): void
    {
        parent::setUp();

        $redisHost = getenv('AI_QUOTA_TEST_REDIS_HOST');
        $redisPort = getenv('AI_QUOTA_TEST_REDIS_PORT');
        $redisDatabase = getenv('AI_QUOTA_TEST_REDIS_DB');
        if (getenv('AI_QUOTA_LEDGER_TEST_REDIS') !== '1'
            || getenv('AI_QUOTA_TEST_REDIS_DISPOSABLE') !== '1'
            || ! is_string($redisHost) || $redisHost === ''
            || ! is_string($redisPort) || ! ctype_digit($redisPort) || (int) $redisPort < 1 || (int) $redisPort > 65535
            || ! is_string($redisDatabase) || ! ctype_digit($redisDatabase) || (int) $redisDatabase < 1
            || $this->matchesConfiguredRedis($redisHost, (int) $redisPort, (int) $redisDatabase)) {
            self::markTestSkipped('A separate disposable Redis endpoint, database, and explicit test opt-ins are required.');
        }

        config([
            'cache.default' => 'redis',
            'cache.prefix' => 'quota-ledger-test-'.Str::uuid().'-',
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
            'ai.quota_ledger_generation' => '51a735f9-57b1-4e0a-93b1-65f65943728d',
            'ai.quota_ledger_provisioned' => false,
            'ai.quota_rollback_risk_accepted' => false,
            'ai.limits.requests_per_minute' => 1,
            'ai.limits.daily_requests' => 100,
            'ai.features.insights.requests_per_minute' => 1,
            'ai.features.insights.daily_requests' => 100,
        ]);
        app()->forgetInstance('redis');
        app()->forgetInstance('redis.connection');
        app('cache')->purge('redis');
        $this->limiter = app(AiQuotaLimiter::class);
    }

    protected function tearDown(): void
    {
        if (isset($this->limiter)) {
            Cache::store('redis')->forget('ai-quota:reservation-ledger:v4');
        }

        parent::tearDown();
    }

    public function test_missing_ledger_fails_closed_until_explicitly_provisioned(): void
    {
        try {
            $this->limiter->consume($this->context());
            self::fail('Ordinary quota requests must not initialize missing state.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }

        $this->provisionLedger();
        $reservation = $this->limiter->consume($this->context());
        $this->limiter->commit($reservation);

        self::assertNotSame('', $reservation);
    }

    public function test_provisioning_is_explicit_and_cannot_overwrite_an_existing_ledger_by_default(): void
    {
        $this->provisionLedger();
        config(['ai.quota_ledger_provisioned' => false]);

        $this->artisan('ai:quota-ledger:provision')->assertExitCode(1);
    }

    public function test_recovery_requires_a_rotated_generation_and_explicit_provisioning(): void
    {
        $this->provisionLedger();
        Cache::store('redis')->forget('ai-quota:reservation-ledger:v4');
        config([
            'ai.quota_ledger_generation' => 'db77a9c0-1b35-4f09-8e85-1de8120f4484',
            'ai.quota_ledger_provisioned' => false,
        ]);

        $this->artisan('ai:quota-ledger:recover', [
            'previous_generation' => '51a735f9-57b1-4e0a-93b1-65f65943728d',
        ])->expectsConfirmation('This resets quota counters. Confirm the previous generation and approve recovery?', 'yes')
            ->assertExitCode(0);
        config(['ai.quota_ledger_provisioned' => true]);
        config(['ai.quota_rollback_risk_accepted' => true]);
        $reservation = $this->limiter->consume($this->context());

        self::assertNotSame('', $reservation);
    }

    public function test_recovery_accepts_an_existing_ledger_only_when_its_old_generation_matches(): void
    {
        $this->provisionLedger();
        config([
            'ai.quota_ledger_generation' => 'db77a9c0-1b35-4f09-8e85-1de8120f4484',
            'ai.quota_ledger_provisioned' => false,
        ]);

        $this->artisan('ai:quota-ledger:recover', [
            'previous_generation' => '51a735f9-57b1-4e0a-93b1-65f65943728d',
        ])->expectsConfirmation('This resets quota counters. Confirm the previous generation and approve recovery?', 'yes')
            ->assertExitCode(0);
    }

    public function test_lost_or_mismatched_generation_and_corrupt_state_fail_closed(): void
    {
        $this->provisionLedger();
        config(['ai.quota_ledger_provisioned' => false]);
        $this->assertConsumeFailsClosed();
        config(['ai.quota_ledger_provisioned' => true]);

        Cache::store('redis')->forget('ai-quota:reservation-ledger:v4');
        $this->assertConsumeFailsClosed();

        try {
            $this->limiter->release((string) Str::uuid());
            self::fail('A release cannot succeed when the ledger is missing.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }

        $this->provisionLedger();
        $this->putRawLedger('{"version":4,"generation":"different","buckets":{},"reservations":{}}');
        $this->assertConsumeFailsClosed();

        $this->putRawLedger('{"version":5,"generation":"51a735f9-57b1-4e0a-93b1-65f65943728d","buckets":{},"reservations":{}}');
        $this->assertConsumeFailsClosed();

        $this->putRawLedger('not-json');
        $this->assertConsumeFailsClosed();
    }

    public function test_invalid_bucket_counts_fail_closed_for_all_count_shapes(): void
    {
        $this->provisionLedger();
        $reservation = $this->limiter->consume($this->context());
        foreach ([
            'zero' => 0,
            'negative' => -1,
            'fractional' => 0.5,
            'numeric_string' => '1',
            'above_safe_integer' => 9007199254740992,
            'non_numeric' => 'bad',
            'missing' => null,
        ] as $case => $count) {
            $bucket = ['expires_at' => time() + 60];
            if ($case !== 'missing') {
                $bucket['count'] = $count;
            }
            $this->putRawLedger(json_encode([
                'version' => 4,
                'generation' => config('ai.quota_ledger_generation'),
                'buckets' => ['global:minute:invalid' => $bucket],
                'reservations' => new \stdClass,
            ], JSON_THROW_ON_ERROR));

            $this->assertConsumeFailsClosed();
            $this->assertCommitFailsClosed($reservation);
            $this->assertReleaseFailsClosed($reservation);
        }
    }

    public function test_reservation_bucket_lists_must_be_exact_unique_four_item_arrays(): void
    {
        $this->provisionLedger();
        $reservation = $this->limiter->consume($this->context());
        $ledgerKey = 'ai-quota:reservation-ledger:v4';
        $ledger = json_decode($this->rawLedger(), true, flags: JSON_THROW_ON_ERROR);
        $validKeys = $ledger['reservations'][$reservation]['bucket_keys'];

        foreach ([
            'missing' => [$validKeys[0], $validKeys[1], $validKeys[2]],
            'extra' => [...$validKeys, 'unexpected'],
            'duplicate' => [$validKeys[0], $validKeys[1], $validKeys[2], $validKeys[0]],
            'empty' => [$validKeys[0], $validKeys[1], '', $validKeys[3]],
            'wrong_type' => [$validKeys[0], $validKeys[1], 7, $validKeys[3]],
            'sparse_indexes' => [0 => $validKeys[0], 2 => $validKeys[1], 3 => $validKeys[2], 4 => $validKeys[3]],
            'unexpected_index' => [1 => $validKeys[0], 2 => $validKeys[1], 3 => $validKeys[2], 5 => $validKeys[3]],
            'unrelated_windows' => [$validKeys[0], 'global:daily:99999999', $validKeys[2], $validKeys[3]],
            'mismatched_feature_actor' => [$validKeys[0], $validKeys[1], $validKeys[2], preg_replace('/[0-9a-f]{64}$/', str_repeat('a', 64), $validKeys[3])],
        ] as $malformation => $bucketKeys) {
            $ledger['reservations'][$reservation]['bucket_keys'] = $bucketKeys;
            $this->putRawLedger(json_encode($ledger, JSON_THROW_ON_ERROR));
            $malformedLedger = $this->rawLedger();
            $this->assertCommitFailsClosed($reservation);
            $this->assertReleaseFailsClosed($reservation);
            $this->assertConsumeFailsClosed();
            self::assertSame($malformedLedger, $this->rawLedger(), $malformation);
        }

        $ledger['reservations'][$reservation]['bucket_keys'] = $validKeys;
        unset($ledger['buckets'][$validKeys[2]]);
        $this->putRawLedger(json_encode($ledger, JSON_THROW_ON_ERROR));
        $malformedLedger = $this->rawLedger();
        $this->assertCommitFailsClosed($reservation);
        $this->assertReleaseFailsClosed($reservation);
        $this->assertConsumeFailsClosed();
        self::assertSame($malformedLedger, $this->rawLedger());
    }

    public function test_only_pending_reservations_are_eligible_for_commit_release_or_expiry_refund(): void
    {
        $this->provisionLedger();
        $reservation = $this->limiter->consume($this->context());
        $ledgerKey = 'ai-quota:reservation-ledger:v4';
        $ledger = json_decode($this->rawLedger(), true, flags: JSON_THROW_ON_ERROR);

        foreach (['committed', 'released', 'unknown'] as $state) {
            $ledger['reservations'][$reservation]['status'] = $state;
            $this->putRawLedger(json_encode($ledger, JSON_THROW_ON_ERROR));
            $before = $this->rawLedger();

            $this->assertCommitFailsClosed($reservation);
            $this->assertReleaseFailsClosed($reservation);
            $this->assertConsumeFailsClosed();
            self::assertSame($before, $this->rawLedger());
        }
    }

    public function test_safe_integer_boundary_allows_one_final_increment_and_one_refund(): void
    {
        $maximum = 99999999999999;
        config([
            'ai.limits.requests_per_minute' => $maximum,
            'ai.limits.daily_requests' => $maximum,
            'ai.features.insights.requests_per_minute' => $maximum,
            'ai.features.insights.daily_requests' => $maximum,
        ]);
        $this->provisionLedger();
        $first = $this->limiter->consume($this->context());
        $ledgerKey = 'ai-quota:reservation-ledger:v4';
        $ledger = json_decode($this->rawLedger(), true, flags: JSON_THROW_ON_ERROR);
        foreach ($ledger['buckets'] as &$bucket) {
            $bucket['count'] = $maximum - 1;
        }
        unset($bucket);
        $this->putRawLedger(json_encode($ledger, JSON_THROW_ON_ERROR));

        $lastSafeReservation = $this->limiter->consume($this->context());
        $ledger = json_decode($this->rawLedger(), true, flags: JSON_THROW_ON_ERROR);
        foreach ($ledger['buckets'] as $bucket) {
            self::assertSame($maximum, $bucket['count']);
        }
        $this->limiter->release($lastSafeReservation);
        $ledger = json_decode($this->rawLedger(), true, flags: JSON_THROW_ON_ERROR);
        foreach ($ledger['buckets'] as $bucket) {
            self::assertSame($maximum - 1, $bucket['count']);
        }

        $this->assertNotSame('', $first);
        foreach ($ledger['buckets'] as &$bucket) {
            $bucket['count'] = $maximum;
        }
        unset($bucket);
        $this->putRawLedger(json_encode($ledger, JSON_THROW_ON_ERROR));
        $this->assertConsumeFailsClosed();
    }

    public function test_corrupted_ledger_blocks_commit_and_release_without_refund(): void
    {
        $this->provisionLedger();
        $reservation = $this->limiter->consume($this->context());
        $this->putRawLedger('{"version":4,"generation":"broken","buckets":{},"reservations":{}}');

        $this->assertCommitFailsClosed($reservation);
        $this->assertReleaseFailsClosed($reservation);
    }

    public function test_same_generation_valid_old_snapshot_is_not_detectable_without_external_authority(): void
    {
        $this->provisionLedger();
        $this->putRawLedger(json_encode([
            'version' => 4,
            'generation' => config('ai.quota_ledger_generation'),
            'buckets' => new \stdClass,
            'reservations' => new \stdClass,
        ], JSON_THROW_ON_ERROR));

        $reservation = $this->limiter->consume($this->context());

        self::assertNotSame('', $reservation);
    }

    public function test_worker_clock_disagreement_cannot_split_minute_or_day_windows(): void
    {
        config([
            'ai.limits.requests_per_minute' => 1,
            'ai.limits.daily_requests' => 100,
            'ai.features.insights.requests_per_minute' => 1,
            'ai.features.insights.daily_requests' => 100,
        ]);
        $this->provisionLedger();
        $this->travelTo('2020-01-01 23:59:59');
        $this->limiter->consume($this->context());
        $this->travelTo('2040-12-31 00:00:01');

        $this->assertConsumeFailsClosed();
    }

    public function test_redis_lua_window_calculation_is_exact_before_at_and_after_boundaries(): void
    {
        $this->provisionLedger();
        $helpers = (new \ReflectionClass(AiQuotaLimiter::class))->getConstant('VALIDATION_HELPERS');
        self::assertIsString($helpers);

        foreach ([
            [119, 60, 1, 120], [120, 60, 2, 180], [121, 60, 2, 180],
            [172799, 86400, 1, 172800], [172800, 86400, 2, 259200], [172801, 86400, 2, 259200],
        ] as [$timestamp, $width, $expectedWindow, $expectedExpiration]) {
            $result = Cache::store('redis')->getStore()->connection()->eval(
                $helpers."\nlocal id, expiration = quotaWindow(".$timestamp.', '.$width.")\nreturn {id, expiration}",
                0,
            );
            self::assertSame([$expectedWindow, $expectedExpiration], array_map('intval', $result));
        }

        foreach ([
            "{'123', '1000000'}", "{'123', '1.5'}", "{'-1', '0'}",
            "{'123', '0', unexpected = 'x'}", "{'123'}",
        ] as $timeLiteral) {
            $result = Cache::store('redis')->getStore()->connection()->eval(
                $helpers."\nreturn validatedRedisTime(".$timeLiteral.') or -1',
                0,
            );
            self::assertSame(-1, (int) $result);
        }
    }

    public function test_worker_clock_disagreement_cannot_split_day_windows(): void
    {
        config([
            'ai.limits.requests_per_minute' => 100,
            'ai.limits.daily_requests' => 1,
            'ai.features.insights.requests_per_minute' => 100,
            'ai.features.insights.daily_requests' => 1,
        ]);
        $this->provisionLedger();
        $this->travelTo('2020-01-01 23:59:59');
        $this->limiter->consume($this->context());
        $this->travelTo('2040-12-31 00:00:01');

        $this->assertConsumeFailsClosed();
    }

    public function test_simultaneous_reservations_at_the_quota_boundary_cannot_exceed_the_limit(): void
    {
        $this->provisionLedger();
        $workerEnvironment = [
            'AI_QUOTA_TEST_REDIS_HOST' => (string) getenv('AI_QUOTA_TEST_REDIS_HOST'),
            'AI_QUOTA_TEST_REDIS_PORT' => (string) getenv('AI_QUOTA_TEST_REDIS_PORT'),
            'AI_QUOTA_TEST_REDIS_DB' => (string) getenv('AI_QUOTA_TEST_REDIS_DB'),
            'AI_QUOTA_TEST_REDIS_DISPOSABLE' => '1',
            'AI_QUOTA_TEST_REDIS_USERNAME' => getenv('AI_QUOTA_TEST_REDIS_USERNAME') ?: '',
            'AI_QUOTA_TEST_REDIS_PASSWORD' => getenv('AI_QUOTA_TEST_REDIS_PASSWORD') ?: '',
            'AI_QUOTA_TEST_PREFIX' => (string) config('cache.prefix'),
            'AI_QUOTA_TEST_GENERATION' => (string) config('ai.quota_ledger_generation'),
            'AI_QUOTA_TEST_SIGNING_KEY' => hash('sha256', 'concurrent quota test signing key'),
        ];
        $processes = [];
        for ($worker = 0; $worker < 8; $worker++) {
            $processes[] = new Process([
                PHP_BINARY,
                base_path('tests/Support/ai-quota-ledger-reservation-worker.php'),
            ], base_path(), $workerEnvironment, timeout: 20);
        }
        foreach ($processes as $process) {
            $process->start();
        }
        Cache::store('redis')->put('quota-concurrency-start', true, 30);

        $reserved = 0;
        foreach ($processes as $process) {
            $process->wait();
            self::assertSame(0, $process->getExitCode(), $process->getErrorOutput());
            if (trim($process->getOutput()) === 'reserved') {
                $reserved++;
            }
        }

        self::assertSame(1, $reserved);
    }

    public function test_recovery_with_the_same_generation_is_rejected(): void
    {
        $this->provisionLedger();
        config(['ai.quota_ledger_provisioned' => false]);
        $this->artisan('ai:quota-ledger:recover', [
            'previous_generation' => config('ai.quota_ledger_generation'),
        ])->assertExitCode(1);

        $this->assertConsumeFailsClosed();
    }

    public function test_release_and_commit_are_one_time_terminal_transitions(): void
    {
        $this->provisionLedger();
        $released = $this->limiter->consume($this->context());
        $this->limiter->release($released);
        $this->assertReleaseFailsClosed($released);
        $this->assertCommitFailsClosed($released);

        $committed = $this->limiter->consume($this->context());
        $this->limiter->commit($committed);
        $this->assertReleaseFailsClosed($committed);
        $this->assertCommitFailsClosed($committed);
    }

    public function test_expired_reservation_is_refunded_and_does_not_corrupt_later_quota(): void
    {
        $this->provisionLedger();
        $expired = $this->limiter->consume($this->context());
        $ledger = json_decode($this->rawLedger(), true, flags: JSON_THROW_ON_ERROR);
        $ledger['reservations'][$expired]['expires_at'] = time() - 1;
        $this->putRawLedger(json_encode($ledger, JSON_THROW_ON_ERROR));

        $this->assertCommitFailsClosed($expired);
        $next = $this->limiter->consume($this->context());

        self::assertNotSame('', $next);
    }

    public function test_rejected_reservation_does_not_partially_increment_and_release_refunds_once(): void
    {
        $this->provisionLedger();
        $first = $this->limiter->consume($this->context());
        $this->assertConsumeFailsClosed();
        $this->limiter->release($first);
        $second = $this->limiter->consume($this->context());

        self::assertNotSame('', $second);
    }

    public function test_every_retry_attempt_gets_a_distinct_reservation(): void
    {
        config([
            'ai.limits.requests_per_minute' => 3,
            'ai.features.insights.requests_per_minute' => 3,
        ]);
        $this->provisionLedger();

        $firstAttempt = $this->limiter->consume($this->context());
        $retryAttempt = $this->limiter->consume($this->context());
        $this->limiter->commit($firstAttempt);
        $this->limiter->commit($retryAttempt);

        self::assertNotSame($firstAttempt, $retryAttempt);
    }

    private function assertConsumeFailsClosed(): void
    {
        try {
            $this->limiter->consume($this->context());
            self::fail('Quota state or quota exhaustion must reject the reservation.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    private function provisionLedger(): void
    {
        config(['ai.quota_ledger_provisioned' => false]);
        $this->artisan('ai:quota-ledger:provision')->assertExitCode(0);
        config(['ai.quota_ledger_provisioned' => true]);
        config(['ai.quota_rollback_risk_accepted' => true]);
    }

    private function rawLedger(): string
    {
        $store = Cache::store('redis')->getStore();
        self::assertInstanceOf(RedisStore::class, $store);
        $value = $store->connection()->get($store->getPrefix().'ai-quota:reservation-ledger:v4');
        self::assertIsString($value);

        return $value;
    }

    private function putRawLedger(string $value, int $ttl = 300): void
    {
        $store = Cache::store('redis')->getStore();
        self::assertInstanceOf(RedisStore::class, $store);
        $result = $store->connection()->set(
            $store->getPrefix().'ai-quota:reservation-ledger:v4',
            $value,
            'EX',
            $ttl,
        );
        self::assertSame('OK', (string) $result);
    }

    private function matchesConfiguredRedis(string $host, int $port, int $database): bool
    {
        foreach (['default', 'cache'] as $connectionName) {
            $connection = config("database.redis.{$connectionName}", []);
            if (is_array($connection)
                && strtolower((string) ($connection['host'] ?? '')) === strtolower($host)
                && (int) ($connection['port'] ?? 0) === $port
                && (int) ($connection['database'] ?? 0) === $database) {
                return true;
            }
        }

        return false;
    }

    private function assertReleaseFailsClosed(string $reservation): void
    {
        try {
            $this->limiter->release($reservation);
            self::fail('A release is only valid for a pending reservation.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    private function assertCommitFailsClosed(string $reservation): void
    {
        try {
            $this->limiter->commit($reservation);
            self::fail('A commit is only valid for a pending, unexpired reservation.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    private function context(): AiAuthorizationContext
    {
        config(['ai.authorization.signing_key' => hash('sha256', 'isolated quota integration test signing key')]);
        $claims = [
            'feature' => 'insights',
            'operation' => 'reporting_insights',
            'execution_kind' => 'authenticated_user',
            'actor_type' => 'authenticated_user',
            'actor_id' => '5',
            'subject_ids' => [],
            'municipality_id' => null,
            'operation_parameters' => ['period_days' => 30],
            'consent_evidence_hash' => hash('sha256', 'quota integration test evidence'),
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinute()->timestamp,
            'nonce' => (string) Str::uuid(),
            'payload_hash' => str_repeat('a', 64),
        ];
        $signature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), (string) config('ai.authorization.signing_key'));

        return AiAuthorizationContext::fromSignedClaims($claims, $signature);
    }
}
