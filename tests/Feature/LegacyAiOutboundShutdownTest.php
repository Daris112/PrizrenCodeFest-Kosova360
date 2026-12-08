<?php

namespace Tests\Feature;

use App\Models\PoliceReport;
use App\Services\AI\AssistantProviderException;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\GatewayMigrationPendingAssistantProvider;
use App\Services\Language\TranslationService;
use App\Services\SemanticSimilarityService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LegacyAiOutboundShutdownTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'ai.enabled' => true,
            'ai.provider' => 'openai',
            'ai.legacy_outbound_enabled' => false,
        ]);
    }

    public function test_unmigrated_assistant_provider_rejects_before_http_transmission(): void
    {
        Http::preventStrayRequests();

        try {
            app(GatewayMigrationPendingAssistantProvider::class)->reply(
                [['role' => 'user', 'content' => 'PRIVATE_CONVERSATION_SENTINEL']],
                'Private system prompt.',
            );
            self::fail('Unmigrated assistant requests must not send outside the authorized gateway.');
        } catch (AssistantProviderException $exception) {
            self::assertSame('configuration', $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_unmigrated_assistant_provider_binding_remains_fail_closed(): void
    {
        Http::preventStrayRequests();
        try {
            app(GatewayMigrationPendingAssistantProvider::class)->reply(
                [['role' => 'user', 'content' => 'PRIVATE_CONVERSATION_SENTINEL']],
                'Prompt',
            );
            self::fail('The legacy binding must not transmit outside the gateway.');
        } catch (AssistantProviderException $exception) {
            self::assertSame('configuration', $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_translation_entry_points_reject_without_calling_the_provider(): void
    {
        Http::preventStrayRequests();
        $translations = app(TranslationService::class);
        try {
            $translations->translateCommunityReportField(1, 'title', 'PRIVATE_TRANSLATION_SENTINEL', 'sq', 'en');
            self::fail('Translation must require an authorized translation job.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::PolicyDenied, $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_semantic_duplicate_detection_returns_unavailable_without_sending_report_text(): void
    {
        Http::preventStrayRequests();
        $source = new PoliceReport;
        $source->title = 'PRIVATE_DUPLICATE_SENTINEL';
        $source->description = 'Private source report text.';
        $candidate = new PoliceReport;
        $candidate->title = 'PRIVATE_CANDIDATE_SENTINEL';
        $candidate->description = 'Private candidate report text.';

        $result = app(SemanticSimilarityService::class)->compare($source, [$candidate]);

        self::assertSame(['scores' => [], 'status' => 'unavailable'], $result);
        Http::assertNothingSent();
    }

    public function test_assistant_route_fails_closed_without_openai_configuration(): void
    {
        Http::preventStrayRequests();
        config(['ai.openai.api_key' => null]);
        $this->postJson(route('intelligence.messages.store'), [
            'ai_consent' => true,
            'message' => 'How can I find community services?',
            'request_id' => 'f76d4c93-aad6-4e2a-bbad-1ae47c37cde1',
        ])->assertServiceUnavailable()
            ->assertJsonPath('error.code', 'configuration');

        Http::assertNothingSent();
    }

    public function test_migrated_ai_operations_are_registered_in_the_gateway_allowlist(): void
    {
        self::assertSame(['civic_assistant_chat', 'reporting_insights', 'language_translation', 'community_duplicate_detection'], config('ai.gateway.enabled_operations'));
    }
}
