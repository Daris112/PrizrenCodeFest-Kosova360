<?php

namespace Tests\Unit\Services\AI\Gateway;

use App\Services\AI\Gateway\AiAuthorizationContext;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\Gateway\AiRequestIntegrity;
use Illuminate\Cache\ArrayStore;
use Illuminate\Cache\RedisStore;
use Illuminate\Cache\Repository;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Contracts\Redis\Factory as RedisFactory;
use Illuminate\Redis\Connections\Connection;
use Illuminate\Redis\Connections\PhpRedisConnection;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class AiQuotaLimiterTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.quota_ledger_generation' => '51a735f9-57b1-4e0a-93b1-65f65943728d',
            'ai.quota_ledger_provisioned' => true,
            'ai.quota_rollback_risk_accepted' => true,
        ]);
    }

    public function test_missing_generation_fails_closed_before_accessing_redis(): void
    {
        config(['ai.quota_ledger_generation' => null]);
        $factory = Mockery::mock(Factory::class);
        $factory->shouldNotReceive('store');

        try {
            (new AiQuotaLimiter($factory))->consume($this->context());
            self::fail('Quota reservations require the externally provisioned generation marker.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    public function test_unanchored_rollback_risk_blocks_quota_operations_by_default(): void
    {
        config(['ai.quota_rollback_risk_accepted' => false]);
        $factory = Mockery::mock(Factory::class);
        $factory->shouldNotReceive('store');

        try {
            (new AiQuotaLimiter($factory))->consume($this->context());
            self::fail('Quota operations require explicit acceptance of the missing independent rollback authority.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    public function test_non_redis_cache_fails_closed_without_a_reservation(): void
    {
        $repository = Mockery::mock(Repository::class);
        $repository->shouldReceive('getStore')->once()->andReturn(new ArrayStore);
        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('store')->once()->andReturn($repository);

        try {
            (new AiQuotaLimiter($factory))->consume($this->context());
            self::fail('A cache without the required atomic script support must fail closed.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    public function test_all_quota_dimensions_are_checked_and_written_in_one_atomic_script(): void
    {
        $correlationId = '5b3b9123-91ec-49fc-a495-69cf9a404100';
        $connection = Mockery::mock(PhpRedisConnection::class);
        $connection->shouldReceive('command')->once()->withArgs(static function (string $command, array $parameters): bool {
            self::assertSame('eval', $command);
            self::assertSame(1, $parameters[2]);
            self::assertStringContainsString("redis.call('TIME')", $parameters[0]);
            self::assertStringContainsString('1 persists a reservation, 0 rejects configured limits, and -1 fails closed', $parameters[0]);
            self::assertSame('test-cache:ai-quota:reservation-ledger:v4', $parameters[1][0]);
            self::assertSame('259200', $parameters[1][1]);
            self::assertSame('51a735f9-57b1-4e0a-93b1-65f65943728d', $parameters[1][3]);
            self::assertCount(10, $parameters[1]);

            return true;
        })->andReturn(1);
        $factory = $this->factoryForConnection($connection);

        $reservationId = (new AiQuotaLimiter($factory))->consume($this->context(), $correlationId);

        self::assertMatchesRegularExpression('/\A[0-9a-f-]{36}\z/i', $reservationId);
    }

    public function test_rejected_atomic_reservation_fails_closed_without_partial_cache_writes(): void
    {
        $correlationId = '7d3f2eb8-d8e8-4cc5-9030-41b59df5105b';
        $connection = Mockery::mock(PhpRedisConnection::class);
        $connection->shouldReceive('command')->once()->withArgs(static fn (string $command): bool => $command === 'eval')->andReturn(0);
        $factory = $this->factoryForConnection($connection);
        $this->expectSanitizedQuotaDiagnostic('notice', 'quota_rejected', 0, null, $correlationId);

        try {
            (new AiQuotaLimiter($factory))->consume($this->context(), $correlationId);
            self::fail('A rejected atomic reservation must fail closed.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    public function test_script_safety_rejection_fails_closed_and_is_distinguished(): void
    {
        $correlationId = '84ca4f68-1cd0-48fc-8ab8-2425f463f04c';
        $connection = Mockery::mock(PhpRedisConnection::class);
        $connection->shouldReceive('command')->once()->withArgs(static fn (string $command): bool => $command === 'eval')->andReturn(-1);
        $factory = $this->factoryForConnection($connection);
        $this->expectSanitizedQuotaDiagnostic('error', 'script_safety_rejection', -1, null, $correlationId);

        try {
            (new AiQuotaLimiter($factory))->consume($this->context(), $correlationId);
            self::fail('An invalid ledger reservation result must fail closed.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    public function test_unexpected_lua_return_fails_closed_and_is_distinguished(): void
    {
        $correlationId = '4bf30f9e-1af8-46ef-877a-53fe7b179411';
        $connection = Mockery::mock(PhpRedisConnection::class);
        $connection->shouldReceive('command')->once()->withArgs(static fn (string $command): bool => $command === 'eval')->andReturn(7);
        $factory = $this->factoryForConnection($connection);
        $this->expectSanitizedQuotaDiagnostic('error', 'unexpected_script_return', 7, null, $correlationId);

        try {
            (new AiQuotaLimiter($factory))->consume($this->context(), $correlationId);
            self::fail('An unknown Lua return code must fail closed.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    public function test_redis_script_exception_fails_closed_and_logs_only_safe_metadata(): void
    {
        $correlationId = '6a19def7-0f13-4658-a927-23d5a5ed3e02';
        $connection = Mockery::mock(PhpRedisConnection::class);
        $connection->shouldReceive('command')->once()->withArgs(static fn (string $command): bool => $command === 'eval')->andThrow(new \RuntimeException('private redis credential and prompt must not be logged'));
        $factory = $this->factoryForConnection($connection);
        $this->expectSanitizedQuotaDiagnostic('error', 'redis_execution_error', null, \RuntimeException::class, $correlationId);

        try {
            (new AiQuotaLimiter($factory))->consume($this->context(), $correlationId);
            self::fail('An unavailable atomic reservation backend must fail closed.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    private function expectSanitizedQuotaDiagnostic(
        string $level,
        string $failureCategory,
        ?int $scriptReturnCode,
        ?string $exceptionClass,
        string $correlationId,
    ): void {
        Log::shouldReceive('log')
            ->once()
            ->with($level, Mockery::type('string'), Mockery::on(static function (array $context) use ($failureCategory, $scriptReturnCode, $exceptionClass, $correlationId): bool {
                $serialized = json_encode($context, JSON_THROW_ON_ERROR);
                $expectedKeys = ['correlation_id', 'failure_category', 'operation'];
                if ($scriptReturnCode !== null) {
                    $expectedKeys[] = 'script_return_code';
                }
                if ($exceptionClass !== null) {
                    $expectedKeys[] = 'exception_class';
                }
                sort($expectedKeys);
                $actualKeys = array_keys($context);
                sort($actualKeys);

                return $actualKeys === $expectedKeys
                    && $context['failure_category'] === $failureCategory
                    && ($scriptReturnCode === null || $context['script_return_code'] === $scriptReturnCode)
                    && ($exceptionClass === null || $context['exception_class'] === $exceptionClass)
                    && $context['operation'] === 'reporting_insights'
                    && $context['correlation_id'] === $correlationId
                    && ! str_contains($serialized, 'private redis credential')
                    && ! str_contains($serialized, 'private prompt');
            }));
    }

    private function factoryForConnection(PhpRedisConnection $connection): Factory
    {
        $redisFactory = new class($connection) implements RedisFactory
        {
            public function __construct(private PhpRedisConnection $connection) {}

            public function connection($name = null): Connection
            {
                return $this->connection;
            }
        };
        $store = new RedisStore($redisFactory, 'test-cache:', 'cache');
        $repository = Mockery::mock(Repository::class);
        $repository->shouldReceive('getStore')->once()->andReturn($store);
        $factory = Mockery::mock(Factory::class);
        $factory->shouldReceive('store')->once()->andReturn($repository);

        return $factory;
    }

    private function context(): AiAuthorizationContext
    {
        config(['ai.authorization.signing_key' => hash('sha256', 'isolated quota test signing key')]);
        $claims = [
            'feature' => 'insights',
            'operation' => 'reporting_insights',
            'execution_kind' => 'authenticated_user',
            'actor_type' => 'authenticated_user',
            'actor_id' => '5',
            'subject_ids' => [],
            'municipality_id' => null,
            'operation_parameters' => ['period_days' => 30],
            'consent_evidence_hash' => hash('sha256', 'quota test evidence'),
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinute()->timestamp,
            'nonce' => 'quota-test-context',
            'payload_hash' => str_repeat('a', 64),
        ];
        $signature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), (string) config('ai.authorization.signing_key'));

        return AiAuthorizationContext::fromSignedClaims($claims, $signature);
    }
}
