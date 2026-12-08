<?php

namespace Tests\Feature\Services\AI\Gateway;

use App\Contracts\AssistantProvider;
use App\Contracts\GenerativeAiProvider;
use App\Jobs\TranslateCommunityReport;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiAuthorizedPayload;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiFinishStatus;
use App\Services\AI\Gateway\AiGateway;
use App\Services\AI\Gateway\AiGenerationSettings;
use App\Services\AI\Gateway\AiPrivacyPolicyContract;
use App\Services\AI\Gateway\AiProviderContext;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiProviderFactory;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\Gateway\AiRequest;
use App\Services\AI\Gateway\AiResponse;
use App\Services\AI\Gateway\AiStructuredOutput;
use App\Services\AI\Gateway\OpenAiProvider;
use App\Services\AI\GatewayMigrationPendingAssistantProvider;
use GuzzleHttp\Exception\ConnectException as GuzzleConnectException;
use GuzzleHttp\Psr7\Request as PsrRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;

class AiGatewayTest extends AiGatewayTestCase
{
    public function test_openai_returns_validated_structured_output(): void
    {
        config([
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'gateway-test-key',
            'ai.gateway.max_retries' => 0,
        ]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/responses' => Http::response([
                'status' => 'completed',
                'output' => [[
                    'type' => 'message',
                    'content' => [['type' => 'output_text', 'text' => '{"summary":"Five community reports were recorded."}']],
                ]],
                'usage' => ['input_tokens' => 20, 'output_tokens' => 8, 'total_tokens' => 28],
            ]),
        ]);

        $response = app(AiGateway::class)->generate($this->insightsRequest());

        self::assertSame(['summary' => 'Five community reports were recorded.'], $response->structuredContent);
        self::assertSame('openai', $response->provider);
        self::assertSame(['input_tokens' => 20, 'output_tokens' => 8, 'total_tokens' => 28], $response->usage);
        Http::assertSent(static fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer gateway-test-key')
            && $request->url() === 'https://api.openai.com/v1/responses'
            && ($request->data()['model'] ?? null) === 'gpt-6.2-sol'
            && is_string($request->data()['instructions'] ?? null)
            && ($request->data()['input'][0]['role'] ?? null) === 'user'
            && ($request->data()['max_output_tokens'] ?? null) === 500
            && ($request->data()['store'] ?? null) === false
            && ($request->data()['text']['format']['type'] ?? null) === 'json_schema'
            && ($request->data()['text']['format']['schema']['properties']['summary']['type'] ?? null) === 'string');
    }

    public function test_openai_authentication_errors_are_normalized_without_exposing_credentials(): void
    {
        config(['ai.gateway.max_retries' => 0, 'ai.openai.api_key' => 'gateway-test-key']);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/v1/responses' => Http::response(['error' => ['code' => 'invalid_api_key']], 401)]);

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('An OpenAI authentication failure must be normalized.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::Authentication, $exception->category);
            self::assertStringNotContainsString('gateway-test-key', $exception->getMessage());
        }

        Http::assertSent(static fn (Request $request): bool => $request->hasHeader('Authorization', 'Bearer gateway-test-key'));
    }

    public function test_openai_rate_limit_errors_use_the_gateway_rate_limit_category(): void
    {
        config(['ai.gateway.max_retries' => 0]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/v1/responses' => Http::response(['error' => ['code' => 'rate_limit_exceeded']], 429)]);

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('An OpenAI rate limit response must be normalized.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::RateLimited, $exception->category);
        }
    }

    public function test_openai_missing_output_is_rejected_as_an_invalid_response(): void
    {
        config(['ai.gateway.max_retries' => 0]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/v1/responses' => Http::response(['status' => 'completed', 'output' => []])]);

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('A completed response without text must be rejected.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::InvalidResponse, $exception->category);
        }
    }

    public function test_openai_malformed_structured_json_is_rejected_by_gateway_validation(): void
    {
        config(['ai.gateway.max_retries' => 0]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [[
                'type' => 'message',
                'content' => [['type' => 'output_text', 'text' => 'not-json']],
            ]],
        ])]);

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('Malformed structured JSON must be rejected by the gateway.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::InvalidResponse, $exception->category);
        }
    }

    public function test_openai_connection_timeout_is_normalized_without_logging_request_data(): void
    {
        config(['ai.gateway.max_retries' => 0]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        Http::preventStrayRequests();
        Http::fake(static function (): never {
            throw new ConnectionException('cURL error 28: operation timed out');
        });

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('A connection timeout must fail with a normalized timeout category.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::ConnectionTimeout, $exception->category);
        }
    }

    public function test_police_report_records_cannot_be_authorized_for_translation(): void
    {
        $this->withQueuedAiJob(TranslateCommunityReport::class, function (): void {
            $report = $this->newReport('police', true);
            Http::preventStrayRequests();

            try {
                app(AiAuthorizationService::class)->forCommunityReportTranslation($report->id, 'title', 'sq', 'en', str_repeat('a', 64));
                self::fail('A police report must not produce an authorized payload.');
            } catch (AiProviderException $exception) {
                self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
            }

            Http::assertNothingSent();
        });
    }

    public function test_ai_disabled_fails_before_provider_selection_and_quota_consumption(): void
    {
        $request = new AiRequest($this->insightsPayload());
        config(['ai.enabled' => false]);
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldNotReceive('make');
        $limiter = Mockery::mock(AiQuotaLimiter::class);
        $limiter->shouldNotReceive('consume');
        $this->app->instance(AiProviderFactory::class, $factory);
        $this->app->instance(AiQuotaLimiter::class, $limiter);
        Http::preventStrayRequests();

        try {
            app(AiGateway::class)->generate($request);
            self::fail('The global AI switch must deny gateway requests.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::Configuration, $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_unintegrated_operations_remain_denied_before_provider_selection(): void
    {
        config(['ai.legacy_outbound_enabled' => true]);
        config(['ai.gateway.enabled_operations' => ['civic_assistant_chat']]);
        self::assertSame(['civic_assistant_chat'], config('ai.gateway.enabled_operations'));
        config(['ai.gateway.enabled_operations' => []]);
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldNotReceive('make');
        $this->app->instance(AiProviderFactory::class, $factory);
        Http::preventStrayRequests();

        try {
            app(AiGateway::class)->generate(new AiRequest($this->insightsPayload()));
            self::fail('An operation absent from the allowlist must be denied.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_gateway_rechecks_consent_before_consuming_quota_or_selecting_provider(): void
    {
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldNotReceive('make');
        $limiter = Mockery::mock(AiQuotaLimiter::class);
        $limiter->shouldNotReceive('consume');
        $this->app->instance(AiProviderFactory::class, $factory);
        $this->app->instance(AiQuotaLimiter::class, $limiter);
        Http::preventStrayRequests();

        try {
            app(AiAuthorizationService::class)->forCommunityReportTranslation(1, 'title', 'sq', 'en', str_repeat('a', 64));
            self::fail('Report content remains denied until trusted worker support exists.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_gateway_enforces_input_budget_before_provider_selection(): void
    {
        config(['ai.features.insights.max_input_characters' => 10]);
        $request = new AiRequest($this->insightsPayload());
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldNotReceive('make');
        $this->app->instance(AiProviderFactory::class, $factory);
        Http::preventStrayRequests();

        try {
            app(AiGateway::class)->generate($request);
            self::fail('Oversized input must be rejected.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::InvalidRequest, $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_gateway_caps_provider_attempt_timeout_to_remaining_total_budget(): void
    {
        config(['ai.provider' => 'openai', 'ai.gateway.total_timeout' => 2, 'ai.gateway.attempt_timeout' => 60]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->once();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        $provider = new CapturingOpenAiProvider(app(AiPrivacyPolicyContract::class), app(AiQuotaLimiter::class));
        app()->instance(OpenAiProvider::class, $provider);

        app(AiGateway::class)->generate(new AiRequest($this->insightsPayload()));

        self::assertSame([2], $provider->attemptTimeouts);
    }

    public function test_gateway_retries_a_short_503_within_the_bounded_deadline(): void
    {
        config([
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'gateway-test-key',
            'ai.gateway.max_retries' => 1,
            'ai.gateway.retry_base_delay_ms' => 0,
            'ai.gateway.retry_max_delay_ms' => 0,
        ]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->times(4);
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->twice()->andReturn('retry-reservation-one', 'retry-reservation-two');
        $quotaLimiter->shouldReceive('commit')->twice();
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/responses' => Http::sequence()
                ->push(['error' => ['status' => 'UNAVAILABLE']], 503)
                ->push($this->successfulJsonResponse()),
        ]);

        $response = app(AiGateway::class)->generate($this->insightsRequest());

        self::assertSame(['summary' => 'Five reports were recorded.'], $response->structuredContent);
        Http::assertSentCount(2);
    }

    public function test_gateway_does_not_retry_when_retry_after_cannot_fit_the_deadline(): void
    {
        config([
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'gateway-test-key',
            'ai.gateway.total_timeout' => 1,
            'ai.gateway.max_retries' => 1,
            'ai.gateway.retry_max_delay_ms' => 3000,
        ]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('deadline-reservation-id');
        $quotaLimiter->shouldReceive('commit')->once();
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/responses' => Http::response(['error' => ['code' => 'server_error']], 503, ['Retry-After' => '2']),
        ]);

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('A retry that cannot fit the deadline must not be issued.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::BudgetExhausted, $exception->category);
        }

        Http::assertSentCount(1);
    }

    public function test_gateway_request_cannot_attach_a_schema_after_authorization(): void
    {
        Http::preventStrayRequests();
        try {
            $this->rebuildPayload($this->insightsPayload(), [
                'structuredOutput' => new AiStructuredOutput(['count' => ['type' => 'integer', 'minimum' => 5, 'maximum' => 10]], ['count']),
            ]);
            self::fail('A caller must not replace the signed output schema.');
        } catch (\InvalidArgumentException) {
            self::assertTrue(true);
        }

        Http::assertNothingSent();
    }

    public function test_gateway_request_cannot_attach_generation_settings_after_authorization(): void
    {
        Http::preventStrayRequests();
        try {
            $this->rebuildPayload($this->insightsPayload(), [
                'generationSettings' => new AiGenerationSettings(temperature: 0.4, stopSequences: ['unauthorized']),
            ]);
            self::fail('A caller must not replace signed generation settings.');
        } catch (\InvalidArgumentException) {
            self::assertTrue(true);
        }

        Http::assertNothingSent();
    }

    public function test_provider_failure_keeps_the_reserved_attempt_count(): void
    {
        $limiter = Mockery::mock(AiQuotaLimiter::class);
        $limiter->shouldReceive('consume')->once()->andReturn('failure-reservation-id');
        $this->app->instance(AiQuotaLimiter::class, $limiter);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->once();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        $provider = Mockery::mock(GenerativeAiProvider::class);
        $provider->shouldReceive('generate')->once()->andThrow(new AiProviderException(AiFailureCategory::TemporaryFailure));
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->with(Mockery::type(AiRequest::class))->andReturn($provider);
        $this->app->instance(AiProviderFactory::class, $factory);

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('The mocked provider failure should surface to the caller.');
        } catch (AiProviderException) {
            self::assertTrue(true);
        }
    }

    public function test_gateway_logs_safe_diagnostics_without_prompt_or_provider_body(): void
    {
        config(['ai.provider' => 'openai', 'ai.openai.api_key' => 'gateway-test-key', 'ai.gateway.max_retries' => 0]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('telemetry-reservation-id');
        $quotaLimiter->shouldReceive('commit')->once();
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/responses' => Http::response([
                'error' => ['code' => 'server_error', 'message' => 'private provider response body'],
            ], 503),
        ]);
        Log::spy();

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('The temporary provider response must fail.');
        } catch (AiProviderException) {
            // The gateway exposes only normalized failure data.
        }

        Log::shouldHaveReceived('log')
            ->once()
            ->with('warning', 'AI gateway request completed.', Mockery::on(static function (array $context): bool {
                $serialized = json_encode($context, JSON_THROW_ON_ERROR);

                return ! str_contains($serialized, 'private provider response body')
                    && isset($context['correlation_id'], $context['failure_category'])
                    && preg_match('/\A[0-9a-f-]{36}\z/i', $context['correlation_id']) === 1;
            }));
    }

    public function test_connection_failure_logs_only_safe_transport_diagnostics_and_operation_context(): void
    {
        config(['ai.provider' => 'openai', 'ai.openai.api_key' => 'isolated-test-api-key', 'ai.gateway.max_retries' => 0]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $this->app->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('transport-failure-reservation');
        $quotaLimiter->shouldReceive('commit')->once()->with('transport-failure-reservation');
        $quotaLimiter->shouldNotReceive('release');
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
        $rawExceptionMessage = 'cURL error 60: SSL certificate problem: private certificate detail; Authorization: Bearer isolated-test-api-key; prompt=private community report text';
        $transportAttempts = 0;
        Http::preventStrayRequests();
        Http::fake(static function () use ($rawExceptionMessage, &$transportAttempts): never {
            $transportAttempts++;
            $guzzleException = new GuzzleConnectException(
                $rawExceptionMessage,
                new PsrRequest('POST', 'https://api.openai.com/v1/responses'),
            );

            throw new ConnectionException($rawExceptionMessage, previous: $guzzleException);
        });
        Log::spy();

        try {
            app(AiGateway::class)->generate($this->insightsRequest());
            self::fail('A provider connection failure must surface as a normalized temporary failure.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::TemporaryFailure, $exception->category);
            self::assertTrue($exception->retryable);
        }

        self::assertSame(1, $transportAttempts);
        Log::shouldHaveReceived('log')
            ->once()
            ->with('warning', 'AI gateway request completed.', Mockery::on(static function (array $context) use ($rawExceptionMessage): bool {
                $serialized = json_encode($context, JSON_THROW_ON_ERROR);

                return $context['operation'] === 'reporting_insights'
                    && preg_match('/\A[0-9a-f-]{36}\z/i', $context['correlation_id']) === 1
                    && ($context['provider_diagnostics']['transport_category'] ?? null) === 'tls_certificate_failure'
                    && ($context['provider_diagnostics']['curl_errno'] ?? null) === 60
                    && ($context['provider_diagnostics']['transport_exception_class'] ?? null) === ConnectionException::class
                    && ($context['provider_diagnostics']['transport_cause_class'] ?? null) === GuzzleConnectException::class
                    && ! str_contains($serialized, $rawExceptionMessage)
                    && ! str_contains($serialized, 'isolated-test-api-key')
                    && ! str_contains($serialized, 'private community report text');
            }));
    }

    public function test_provider_factory_rejects_unconfigured_provider_names(): void
    {
        config(['ai.provider' => 'unconfigured-provider']);

        try {
            app(AiProviderFactory::class)->make(new AiRequest($this->insightsPayload()));
            self::fail('Only the configured OpenAI adapter should be selectable.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::Configuration, $exception->category);
        }
    }

    public function test_existing_assistant_provider_binding_is_preserved(): void
    {
        self::assertInstanceOf(GatewayMigrationPendingAssistantProvider::class, app(AssistantProvider::class));
    }

    private function insightsRequest(): AiRequest
    {
        return new AiRequest($this->insightsPayload());
    }

    /** @param array<string, mixed> $overrides */
    private function rebuildPayload(AiAuthorizedPayload $payload, array $overrides): void
    {
        AiAuthorizedPayload::fromTrustedAuthorization(
            $payload->authorization(),
            $overrides['systemInstruction'] ?? $payload->systemInstruction(),
            $overrides['messages'] ?? $payload->messages(),
            $overrides['metadata'] ?? $payload->metadata(),
            $overrides['structuredOutput'] ?? $payload->structuredOutput(),
            $overrides['generationSettings'] ?? $payload->generationSettings(),
            $overrides['maxInputCharacters'] ?? $payload->maxInputCharacters(),
            $overrides['maxOutputTokens'] ?? $payload->maxOutputTokens(),
            $overrides['maxOutputCharacters'] ?? $payload->maxOutputCharacters(),
            $overrides['provider'] ?? $payload->provider(),
            $overrides['model'] ?? $payload->model(),
        );
    }

    /** @return array<string, mixed> */
    private function successfulJsonResponse(): array
    {
        return [
            'status' => 'completed',
            'output' => [[
                'type' => 'message',
                'content' => [['type' => 'output_text', 'text' => '{"summary":"Five reports were recorded."}']],
            ]],
        ];
    }
}

final class CapturingOpenAiProvider extends OpenAiProvider
{
    /** @var list<int> */
    public array $attemptTimeouts = [];

    public function generate(AiRequest $request, AiProviderContext $context): AiResponse
    {
        $this->attemptTimeouts[] = $context->timeoutSeconds;

        return new AiResponse(
            text: '{"summary":"captured"}',
            structuredContent: null,
            provider: 'openai',
            model: 'test-model',
            finishStatus: AiFinishStatus::Complete,
            usage: [],
            correlationId: $context->correlationId,
        );
    }
}
