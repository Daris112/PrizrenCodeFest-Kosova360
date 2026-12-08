<?php

namespace Tests\Feature\Services\AI\Gateway;

use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiGateway;
use App\Services\AI\Gateway\AiMessage;
use App\Services\AI\Gateway\AiMessageRole;
use App\Services\AI\Gateway\AiPrivacyPolicyContract;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiProviderFactory;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\Gateway\AiRequest;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request as GuzzleRequest;
use GuzzleHttp\Psr7\Response as GuzzleResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Tests\TestCase;

class OpenAiProviderTransferDiagnosticsTest extends TestCase
{
    public function test_successful_guzzle_transfer_logs_only_allow_listed_stats_and_commits_quota(): void
    {
        $this->configureAssistantGateway();
        $quotaLimiter = $this->mockQuotaLimiter();
        $privacyPolicy = $this->mockPrivacyPolicy();
        $mockHandler = new MockHandler([
            new GuzzleResponse(200, ['Content-Type' => 'application/json'], json_encode([
                'status' => 'completed',
                'output' => [[
                    'type' => 'message',
                    'content' => [['type' => 'output_text', 'text' => 'A safe response.']],
                ]],
            ], JSON_THROW_ON_ERROR)),
        ]);
        $this->useGuzzleMockHandler($mockHandler);
        Log::spy();

        $response = $this->gateway($privacyPolicy, $quotaLimiter)->generate($this->assistantRequest());

        self::assertSame('A safe response.', $response->text);
        self::assertSame(0, count($mockHandler));
        Log::shouldHaveReceived('info')
            ->once()
            ->with('OpenAI Guzzle transfer diagnostics.', Mockery::on(static function (array $context): bool {
                $serialized = json_encode($context, JSON_THROW_ON_ERROR);

                return $context['operation'] === 'civic_assistant_chat'
                    && preg_match('/\A[0-9a-f-]{36}\z/i', $context['correlation_id']) === 1
                    && $context['http_response_received'] === true
                    && $context['transport_stage'] === 'response_received'
                    && ! str_contains($serialized, 'sentinel-api-key')
                    && ! str_contains($serialized, 'sentinel-prompt')
                    && ! str_contains($serialized, 'A safe response.');
            }));
    }

    public function test_failed_guzzle_connection_logs_safe_stats_and_preserves_committed_quota(): void
    {
        $this->configureAssistantGateway();
        $quotaLimiter = $this->mockQuotaLimiter();
        $privacyPolicy = $this->mockPrivacyPolicy();
        $rawExceptionMessage = 'cURL error 7: Connection refused; Authorization: Bearer sentinel-api-key; prompt=sentinel-prompt';
        $mockHandler = new MockHandler([
            new ConnectException($rawExceptionMessage, new GuzzleRequest('POST', 'https://api.openai.com/v1/responses')),
        ]);
        $this->useGuzzleMockHandler($mockHandler);
        Log::spy();

        try {
            $this->gateway($privacyPolicy, $quotaLimiter)->generate($this->assistantRequest());
            self::fail('A Guzzle connection failure must surface as a normalized provider failure.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::TemporaryFailure, $exception->category);
            self::assertTrue($exception->retryable);
        }

        self::assertSame(0, count($mockHandler));
        Log::shouldHaveReceived('info')
            ->once()
            ->with('OpenAI Guzzle transfer diagnostics.', Mockery::on(static function (array $context) use ($rawExceptionMessage): bool {
                $serialized = json_encode($context, JSON_THROW_ON_ERROR);

                return $context['operation'] === 'civic_assistant_chat'
                    && preg_match('/\A[0-9a-f-]{36}\z/i', $context['correlation_id']) === 1
                    && $context['curl_errno'] === 7
                    && $context['transport_category'] === 'connection_refused'
                    && $context['transport_stage'] === 'tcp_connection'
                    && $context['http_response_received'] === false
                    && ! str_contains($serialized, $rawExceptionMessage)
                    && ! str_contains($serialized, 'sentinel-api-key')
                    && ! str_contains($serialized, 'sentinel-prompt');
            }));

        Log::shouldHaveReceived('log')
            ->once()
            ->with('warning', 'AI gateway request completed.', Mockery::on(static function (array $context) use ($rawExceptionMessage): bool {
                $diagnostics = $context['provider_diagnostics'] ?? [];
                $serialized = json_encode($context, JSON_THROW_ON_ERROR);

                return ($diagnostics['curl_errno'] ?? null) === 7
                    && ($diagnostics['transport_stage'] ?? null) === 'tcp_connection'
                    && $context['operation'] === 'civic_assistant_chat'
                    && ! str_contains($serialized, $rawExceptionMessage)
                    && ! str_contains($serialized, 'sentinel-api-key')
                    && ! str_contains($serialized, 'sentinel-prompt');
            }));
    }

    private function configureAssistantGateway(): void
    {
        config([
            'ai.enabled' => true,
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'sentinel-api-key',
            'ai.authorization.signing_key' => hash('sha256', 'isolated transfer diagnostics signing key'),
            'ai.gateway.enabled_operations' => ['civic_assistant_chat'],
            'ai.gateway.max_retries' => 0,
            'ai.gateway.safe_telemetry' => true,
            'ai.models.global_fallback' => 'gpt-6.2-sol',
            'ai.models.operations.civic_assistant_chat' => 'gpt-6.2-sol',
            'ai.features.assistant.max_retries' => 0,
        ]);

        $session = app('session')->driver();
        $session->start();
        request()->setLaravelSession($session);
    }

    private function mockQuotaLimiter(): AiQuotaLimiter
    {
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andReturn('transfer-diagnostics-reservation');
        $quotaLimiter->shouldReceive('commit')->once()->with('transfer-diagnostics-reservation');
        $quotaLimiter->shouldNotReceive('release');

        return $quotaLimiter;
    }

    private function mockPrivacyPolicy(): AiPrivacyPolicyContract
    {
        $privacyPolicy = Mockery::mock(AiPrivacyPolicyContract::class);
        $privacyPolicy->shouldReceive('authorize')->twice();

        return $privacyPolicy;
    }

    private function gateway(AiPrivacyPolicyContract $privacyPolicy, AiQuotaLimiter $quotaLimiter): AiGateway
    {
        app()->instance(AiPrivacyPolicyContract::class, $privacyPolicy);
        app()->instance(AiQuotaLimiter::class, $quotaLimiter);

        return new AiGateway(app(AiProviderFactory::class), $privacyPolicy, $quotaLimiter);
    }

    private function useGuzzleMockHandler(MockHandler $mockHandler): void
    {
        Http::globalMiddleware(static function (callable $handler) use ($mockHandler): callable {
            return static fn ($request, array $options) => $mockHandler($request, $options);
        });
    }

    private function assistantRequest(): AiRequest
    {
        $payload = app(AiAuthorizationService::class)->forAssistant(
            [new AiMessage(AiMessageRole::User, 'sentinel-prompt')],
            'Answer briefly using public civic information.',
            null,
        );

        return new AiRequest($payload);
    }
}
