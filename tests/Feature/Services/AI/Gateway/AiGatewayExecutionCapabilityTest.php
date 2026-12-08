<?php

namespace Tests\Feature\Services\AI\Gateway;

use App\Contracts\GenerativeAiProvider;
use App\Jobs\TranslateCommunityReport;
use App\Services\AI\Gateway\AiAuthorizationContext;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiAuthorizedPayload;
use App\Services\AI\Gateway\AiExecutionCapability;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiFeature;
use App\Services\AI\Gateway\AiFinishStatus;
use App\Services\AI\Gateway\AiGateway;
use App\Services\AI\Gateway\AiGenerationSettings;
use App\Services\AI\Gateway\AiMessage;
use App\Services\AI\Gateway\AiMessageRole;
use App\Services\AI\Gateway\AiPrivacyPolicyContract;
use App\Services\AI\Gateway\AiProviderContext;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiProviderFactory;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\Gateway\AiRequest;
use App\Services\AI\Gateway\AiRequestIntegrity;
use App\Services\AI\Gateway\AiResponse;
use App\Services\AI\Gateway\OpenAiProvider;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Support\Facades\Http;
use LogicException;
use Mockery;
use Tests\TestCase;

class AiGatewayExecutionCapabilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.enabled' => true,
            'ai.provider' => 'openai',
            'ai.models.global_fallback' => 'gpt-6.2-sol',
            'ai.models.operations.reporting_insights' => 'gpt-6.2-sol',
            'ai.openai.api_key' => 'unit-test-key',
            'ai.gateway.enabled_operations' => ['reporting_insights'],
            'ai.gateway.max_retries' => 1,
            'ai.gateway.retry_base_delay_ms' => 0,
            'ai.gateway.retry_max_delay_ms' => 0,
            'ai.features.insights.max_input_characters' => 12000,
            'ai.features.insights.max_output_tokens' => 500,
            'ai.features.insights.max_output_characters' => 2000,
            'ai.authorization.signing_key' => hash('sha256', 'isolated capability test signing key'),
        ]);
    }

    public function test_direct_adapter_call_without_a_gateway_capability_is_denied_without_http(): void
    {
        Http::preventStrayRequests();
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldNotReceive('authorize');
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldNotReceive('commit');
        $quotaLimiter->shouldNotReceive('release');

        foreach ([null, new AiExecutionCapability([], 'forged-signature')] as $capability) {
            try {
                (new OpenAiProvider($privacyPolicy, $quotaLimiter))->generate(
                    $this->request('original payload'),
                    new AiProviderContext('a36d451c-4bd5-4a5d-9e8f-cc850c249426', 1, 10, 500, $capability),
                );
                self::fail('Direct adapter calls without a gateway-issued capability must be denied.');
            } catch (AiProviderException $exception) {
                self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
            }
        }

        Http::assertNothingSent();
    }

    public function test_public_queue_events_never_grant_or_retain_background_identity(): void
    {
        $registry = app(AiExecutionIdentityRegistry::class);
        $job = Mockery::mock(FakeJob::class)->makePartial();
        $job->shouldReceive('resolveQueuedJobClass')->zeroOrMoreTimes()->andReturn(TranslateCommunityReport::class);
        $job->shouldReceive('getJobId')->zeroOrMoreTimes()->andReturn('fabricated-job-id');

        event(new JobProcessing('database', $job));
        self::assertNull($registry->forOperation('language_translation'));
        event(new JobExceptionOccurred('database', $job, new \RuntimeException('isolated test failure')));
        self::assertNull($registry->forOperation('language_translation'));
        event(new JobProcessing('database', $job));
        self::assertNull($registry->forOperation('language_translation'));
        event(new JobProcessed('database', $job));
        self::assertNull($registry->forOperation('language_translation'));
    }

    public function test_gateway_capability_allows_the_adapter_to_transmit_once(): void
    {
        config(['ai.gateway.max_retries' => 0]);
        Http::preventStrayRequests();
        Http::fake([
            'api.openai.com/v1/responses' => Http::response([
                'status' => 'completed',
                'output' => [[
                    'type' => 'message',
                    'content' => [['type' => 'output_text', 'text' => 'ok']],
                ]],
            ]),
        ]);
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('send-reservation-id');
        $quotaLimiter->shouldReceive('commit')->once();
        $provider = new OpenAiProvider($privacyPolicy, $quotaLimiter);
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($provider);

        $response = (new AiGateway($factory, $privacyPolicy, $quotaLimiter))->generate($this->request('single-send payload'));

        self::assertSame('ok', $response->text);
        Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://api.openai.com/v1/responses'
            && ($request->data()['model'] ?? null) === 'gpt-6.2-sol');
        Http::assertSentCount(1);
    }

    public function test_each_retry_reserves_quota_and_gets_a_distinct_single_use_capability(): void
    {
        $request = $this->request('retry payload');
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->twice()->andReturn('retry-reservation-one', 'retry-reservation-two');
        $contexts = [];
        $provider = Mockery::mock(GenerativeAiProvider::class);
        $provider->shouldReceive('generate')->twice()->andReturnUsing(function (AiRequest $request, AiProviderContext $context) use (&$contexts): AiResponse {
            $contexts[] = $context;
            if ($context->attemptNumber === 1) {
                throw new AiProviderException(AiFailureCategory::TemporaryFailure, retryable: true);
            }

            return $this->successfulResponse($context->correlationId);
        });
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($provider);

        $response = (new AiGateway($factory, $privacyPolicy, $quotaLimiter))->generate($request);

        self::assertSame('ok', $response->text);
        self::assertCount(2, $contexts);
        self::assertSame([1, 2], array_map(static fn (AiProviderContext $context): int => $context->attemptNumber, $contexts));
        self::assertNotSame($contexts[0]->capability, $contexts[1]->capability);

        foreach ($contexts as $context) {
            AiGateway::consumeExecutionCapability($context->capability, $request, $context);
        }

        $this->expectException(AiProviderException::class);
        AiGateway::consumeExecutionCapability($contexts[1]->capability, $request, $contexts[1]);
    }

    public function test_failed_provider_transmission_is_counted_and_retry_commits_a_second_reservation(): void
    {
        Http::preventStrayRequests();
        $transmissions = 0;
        Http::fake(static function () use (&$transmissions) {
            $transmissions++;

            return $transmissions === 1
                ? Http::response(['error' => ['status' => 'UNAVAILABLE']], 503)
                : Http::response([
                    'status' => 'completed',
                    'output' => [[
                        'type' => 'message',
                        'content' => [['type' => 'output_text', 'text' => 'ok']],
                    ]],
                ]);
        });
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->times(4);
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->twice()->andReturn('failed-attempt-reservation', 'retry-reservation');
        $quotaLimiter->shouldReceive('commit')->twice();
        $quotaLimiter->shouldNotReceive('release');
        $provider = new OpenAiProvider($privacyPolicy, $quotaLimiter);
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($provider);

        $response = (new AiGateway($factory, $privacyPolicy, $quotaLimiter))->generate($this->request('failed transmission then retry'));

        self::assertSame('ok', $response->text);
        self::assertSame(2, $transmissions);
        Http::assertSentCount(2);
    }

    public function test_quota_rejection_stops_before_provider_execution(): void
    {
        $request = $this->request('quota rejected payload');
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->once();
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andThrow(new AiProviderException(AiFailureCategory::RateLimited));
        $provider = Mockery::mock(GenerativeAiProvider::class);
        $provider->shouldNotReceive('generate');
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($provider);

        $this->expectException(AiProviderException::class);
        (new AiGateway($factory, $privacyPolicy, $quotaLimiter))->generate($request);
    }

    public function test_capability_is_bound_to_its_payload_and_replay_is_rejected(): void
    {
        $request = $this->request('first payload');
        $otherRequest = $this->request('different payload');
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->once();
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('payload-reservation-id');
        $capturedContext = null;
        $provider = Mockery::mock(GenerativeAiProvider::class);
        $provider->shouldReceive('generate')->once()->andReturnUsing(function (AiRequest $request, AiProviderContext $context) use (&$capturedContext): AiResponse {
            $capturedContext = $context;

            return $this->successfulResponse($context->correlationId);
        });
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($provider);
        (new AiGateway($factory, $privacyPolicy, $quotaLimiter))->generate($request);

        try {
            AiGateway::consumeExecutionCapability($capturedContext->capability, $otherRequest, $capturedContext);
            self::fail('A capability for one payload must not authorize another payload.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
        }

        AiGateway::consumeExecutionCapability($capturedContext->capability, $request, $capturedContext);
        $this->expectException(AiProviderException::class);
        AiGateway::consumeExecutionCapability($capturedContext->capability, $request, $capturedContext);
    }

    public function test_capabilities_expire_and_cannot_be_cloned_or_serialized(): void
    {
        $request = $this->request('expiring payload');
        $context = $this->captureContext($request);

        try {
            clone $context->capability;
            self::fail('Capabilities must not be cloned.');
        } catch (LogicException) {
            self::assertTrue(true);
        }

        try {
            serialize($context->capability);
            self::fail('Capabilities must not be serialized.');
        } catch (LogicException) {
            self::assertTrue(true);
        }

        $this->travel(11)->seconds();
        try {
            AiGateway::consumeExecutionCapability($context->capability, $request, $context);
            self::fail('An expired capability must be rejected.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
        } finally {
            $this->travelBack();
        }
    }

    public function test_authorization_context_and_payload_cannot_be_cloned_serialized_or_reconstructed(): void
    {
        $request = $this->request('non-transferable context');
        $providerContext = $this->captureContext($request);

        foreach ([$request->payload->authorization(), $request->payload, $providerContext] as $artifact) {
            try {
                clone $artifact;
                self::fail('Authorization artifacts must not be cloned.');
            } catch (LogicException) {
                self::assertTrue(true);
            }

            try {
                serialize($artifact);
                self::fail('Authorization artifacts must not be serialized.');
            } catch (LogicException) {
                self::assertTrue(true);
            }
        }

        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->authorize($request->payload);
    }

    public function test_final_authorization_rejection_prevents_transmission(): void
    {
        Http::preventStrayRequests();
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice()->andReturnUsing(static function (): void {
            static $calls = 0;
            $calls++;
            if ($calls === 2) {
                throw new AiProviderException(AiFailureCategory::PolicyDenied);
            }
        });
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('revoked-reservation-id');
        $quotaLimiter->shouldReceive('release')->once();
        $provider = new OpenAiProvider($privacyPolicy, $quotaLimiter);
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($provider);

        try {
            (new AiGateway($factory, $privacyPolicy, $quotaLimiter))->generate($this->request('consent-revoked payload'));
            self::fail('The final authorization check must prevent the outbound request.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
        }

        Http::assertNothingSent();
    }

    private function captureContext(AiRequest $request): AiProviderContext
    {
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->once();
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('captured-reservation-id');
        $capturedContext = null;
        $provider = Mockery::mock(GenerativeAiProvider::class);
        $provider->shouldReceive('generate')->once()->andReturnUsing(function (AiRequest $request, AiProviderContext $context) use (&$capturedContext): AiResponse {
            $capturedContext = $context;

            return $this->successfulResponse($context->correlationId);
        });
        $factory = Mockery::mock(AiProviderFactory::class);
        $factory->shouldReceive('make')->once()->andReturn($provider);
        (new AiGateway($factory, $privacyPolicy, $quotaLimiter))->generate($request);

        return $capturedContext;
    }

    private function request(string $message): AiRequest
    {
        $signingKey = (string) config('ai.authorization.signing_key');
        $feature = AiFeature::Insights;
        $operation = 'reporting_insights';
        $systemInstruction = 'Return a short summary.';
        $messages = [new AiMessage(AiMessageRole::User, $message)];
        $metadata = ['from' => today()->toDateString(), 'to' => today()->toDateString()];
        $structuredOutput = null;
        $generationSettings = new AiGenerationSettings;
        $maxInputCharacters = 12000;
        $maxOutputTokens = 500;
        $maxOutputCharacters = 2000;
        $issuedAt = now()->timestamp;
        $claims = [
            'feature' => $feature->value,
            'operation' => $operation,
            'execution_kind' => 'authenticated_user',
            'actor_type' => 'authenticated_user',
            'actor_id' => '1',
            'subject_ids' => [],
            'municipality_id' => null,
            'operation_parameters' => ['from' => today()->toDateString(), 'to' => today()->toDateString()],
            'consent_evidence_hash' => hash('sha256', 'test evidence'),
            'issued_at' => $issuedAt,
            'expires_at' => $issuedAt + 60,
            'nonce' => 'test-context-nonce',
            'payload_hash' => AiRequestIntegrity::digest(
                $feature,
                $operation,
                'openai',
                'gpt-6.2-sol',
                $systemInstruction,
                $messages,
                $metadata,
                $structuredOutput,
                $generationSettings,
                $maxInputCharacters,
                $maxOutputTokens,
                $maxOutputCharacters,
            ),
        ];
        $signature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), $signingKey);
        $context = AiAuthorizationContext::fromSignedClaims($claims, $signature);
        $payload = AiAuthorizedPayload::fromTrustedAuthorization(
            $context,
            $systemInstruction,
            $messages,
            $metadata,
            $structuredOutput,
            $generationSettings,
            $maxInputCharacters,
            $maxOutputTokens,
            $maxOutputCharacters,
            'openai',
            'gpt-6.2-sol',
        );

        return new AiRequest($payload);
    }

    private function successfulResponse(string $correlationId): AiResponse
    {
        return new AiResponse('ok', null, 'openai', 'gpt-6.2-sol', AiFinishStatus::Complete, [], $correlationId);
    }
}
