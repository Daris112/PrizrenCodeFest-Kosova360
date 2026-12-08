<?php

namespace Tests\Feature;

use App\Services\AI\AssistantKnowledgeService;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Mockery;
use Tests\TestCase;

class IntelligenceGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.enabled' => true,
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'isolated-test-key',
            'ai.models.global_fallback' => 'gpt-6.2-sol',
            'ai.models.operations.civic_assistant_chat' => 'gpt-6.2-sol',
            'ai.authorization.signing_key' => hash('sha256', 'assistant gateway isolated test signing key'),
            'ai.gateway.enabled_operations' => ['civic_assistant_chat'],
            'ai.gateway.max_retries' => 1,
            'ai.features.assistant.max_retries' => 0,
            'ai.quota_ledger_provisioned' => true,
            'ai.quota_rollback_risk_accepted' => true,
            'cache.default' => 'array',
            'session.driver' => 'array',
        ]);

        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('assistant-test-reservation');
        $quotaLimiter->shouldReceive('commit')->zeroOrMoreTimes();
        $quotaLimiter->shouldReceive('release')->zeroOrMoreTimes();
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);

        $knowledge = Mockery::mock(AssistantKnowledgeService::class);
        $knowledge->shouldReceive('for')->zeroOrMoreTimes()->andReturn([
            'verified_navigation' => [],
            'community_categories' => [],
            'public_information' => [],
        ]);
        $this->app->instance(AssistantKnowledgeService::class, $knowledge);

        Http::preventStrayRequests();
    }

    public function test_chatbot_uses_openai_gateway_and_returns_a_validated_message(): void
    {
        $this->fakeAssistantResponse();

        $response = $this->postAssistant('How do I find community services?');

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'Use the community services page.')
            ->assertJsonPath('kind', 'navigation');
        Http::assertSent(static fn (Request $request): bool => $request->url() === 'https://api.openai.com/v1/responses'
            && $request->hasHeader('Authorization', 'Bearer isolated-test-key')
            && ($request->data()['model'] ?? null) === 'gpt-6.2-sol'
            && ($request->data()['store'] ?? null) === false
            && ($request->data()['max_output_tokens'] ?? 0) <= 900
            && ($request->data()['input'][0]['content'] ?? null) === 'How do I find community services?');
    }

    public function test_chat_widget_discloses_openai_processing_without_an_agreement_control(): void
    {
        $view = $this->view('components.intelligence.chat', ['available' => true]);

        $view->assertSeeInOrder([
            'AI-powered assistant:',
            'data-intelligence-transcript',
        ])
            ->assertDontSee('data-intelligence-consent')
            ->assertDontSee('name="ai_consent"');
    }

    public function test_chat_history_is_preserved_but_sensitive_turns_are_excluded(): void
    {
        $this->fakeAssistantResponse();

        $this->withSession([
            'police_connect_intelligence' => [
                'owner' => null,
                'started_at' => now()->timestamp,
                'messages' => [
                    ['role' => 'user', 'content' => 'Where are volunteer activities?', 'time' => now()->toIso8601String()],
                    ['role' => 'assistant', 'content' => 'They are listed under volunteering.', 'time' => now()->toIso8601String()],
                    ['role' => 'user', 'content' => 'POLICE_REPORT_CONTENT_SENTINEL', 'time' => now()->toIso8601String()],
                    ['role' => 'assistant', 'content' => 'Sensitive details withheld.', 'time' => now()->toIso8601String()],
                ],
            ],
        ])->postJson(route('intelligence.messages.store'), $this->requestData('Can you repeat that?'))
            ->assertOk();

        Http::assertSent(static function (Request $request): bool {
            $serialized = json_encode($request->data());

            return is_string($serialized)
                && str_contains($serialized, 'Where are volunteer activities?')
                && str_contains($serialized, 'They are listed under volunteering.')
                && ! str_contains($serialized, 'POLICE_REPORT_CONTENT_SENTINEL')
                && ! str_contains($serialized, 'Sensitive details withheld.');
        });
    }

    public function test_gateway_allowlist_rejection_prevents_provider_transmission(): void
    {
        config(['ai.gateway.enabled_operations' => []]);
        $this->fakeAssistantResponse();

        $this->postAssistant('How do I find community services?')->assertServiceUnavailable();

        Http::assertNothingSent();
    }

    public function test_quota_rejection_stops_before_openai_request(): void
    {
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andThrow(new AiProviderException(AiFailureCategory::RateLimited));
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);

        $this->postAssistant('How do I find community services?')->assertTooManyRequests();

        Http::assertNothingSent();
    }

    public function test_invalid_provider_output_is_rejected_before_display(): void
    {
        $this->fakeOutput('not-json');

        $this->postAssistant('How do I find community services?')
            ->assertStatus(502)
            ->assertJsonPath('error.code', 'invalid_response');
    }

    public function test_openai_authentication_failure_returns_safe_localized_error(): void
    {
        Http::fake(['api.openai.com/v1/responses' => Http::response(['error' => ['code' => 'invalid_api_key']], 401)]);

        $this->postAssistant('How do I find community services?')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', __('intelligence.configuration_error'));
    }

    public function test_openai_rate_limit_is_localized_without_automatic_retry(): void
    {
        Http::fake(['api.openai.com/v1/responses' => Http::response(['error' => ['code' => 'rate_limit_exceeded']], 429)]);

        $this->postAssistant('How do I find community services?')
            ->assertTooManyRequests()
            ->assertJsonPath('message', __('intelligence.rate_limited'));

        Http::assertSentCount(1);
    }

    public function test_openai_insufficient_credits_returns_a_safe_localized_error(): void
    {
        Http::fake(['api.openai.com/v1/responses' => Http::response([
            'error' => ['code' => 'insufficient_quota'],
        ], 429)]);

        $this->postAssistant('How do I find community services?')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', __('intelligence.credits_exhausted'));
    }

    public function test_openai_connection_timeout_returns_a_retryable_localized_error(): void
    {
        $attempts = 0;
        Http::fake(['api.openai.com/v1/responses' => static function () use (&$attempts): never {
            $attempts++;
            throw new ConnectionException('Connection timed out');
        }]);

        $this->postAssistant('How do I find community services?')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', __('intelligence.connection_timeout'))
            ->assertJsonPath('error.retryable', true);

        self::assertSame(1, $attempts);
    }

    public function test_openai_connection_failure_keeps_the_generic_retryable_error_message(): void
    {
        $attempts = 0;
        Http::fake(['api.openai.com/v1/responses' => static function () use (&$attempts): never {
            $attempts++;
            throw new ConnectionException('cURL error 7: Connection refused');
        }]);

        $this->postAssistant('How do I find community services?')
            ->assertServiceUnavailable()
            ->assertJsonPath('message', __('intelligence.provider_unavailable'))
            ->assertJsonPath('error.retryable', true);

        self::assertSame(1, $attempts);
    }

    public function test_duplicate_submission_id_cannot_create_a_second_provider_request(): void
    {
        $this->fakeAssistantResponse();
        $data = $this->requestData('How do I find community services?', 'f76d4c93-aad6-4e2a-bbad-1ae47c37cde1');

        $this->withSession([])->postJson(route('intelligence.messages.store'), $data)->assertOk();
        $this->postJson(route('intelligence.messages.store'), $data)
            ->assertStatus(409)
            ->assertJsonPath('error.code', 'duplicate_submission');

        Http::assertSentCount(1);
    }

    private function postAssistant(string $message): TestResponse
    {
        return $this->withSession([])->postJson(route('intelligence.messages.store'), $this->requestData($message));
    }

    /** @return array{message: string, request_id: string} */
    private function requestData(string $message, string $requestId = '6ec7f3a9-c025-4e18-aafc-1e1e1838bdc9'): array
    {
        return ['message' => $message, 'request_id' => $requestId];
    }

    private function fakeAssistantResponse(): void
    {
        $this->fakeOutput(json_encode([
            'message' => 'Use the community services page.',
            'intent' => 'navigation',
            'draft' => null,
            'links' => [],
        ], JSON_THROW_ON_ERROR));
    }

    private function fakeOutput(string $text): void
    {
        Http::fake(['api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [[
                'type' => 'message',
                'content' => [['type' => 'output_text', 'text' => $text]],
            ]],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 30, 'total_tokens' => 130],
        ])]);
    }
}
