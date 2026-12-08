<?php

namespace Tests\Feature\Services\AI\Gateway;

use App\Jobs\TranslateCommunityReport;
use App\Services\AI\Gateway\AiAuthorizationContext;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiAuthorizedPayload;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiFeature;
use App\Services\AI\Gateway\AiGenerationSettings;
use App\Services\AI\Gateway\AiMessage;
use App\Services\AI\Gateway\AiMessageRole;
use App\Services\AI\Gateway\AiModelResolver;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiRequest;
use App\Services\AI\Gateway\AiRequestIntegrity;
use App\Services\AI\Gateway\AiStructuredOutput;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use LogicException;

class AiAuthorizationServiceTest extends AiGatewayTestCase
{
    public function test_models_are_selected_by_authorized_operation_with_a_global_fallback(): void
    {
        $models = app(AiModelResolver::class);

        self::assertSame('gpt-6.2-sol', $models->resolve('civic_assistant_chat'));
        self::assertSame('gpt-6.2-sol', $models->resolve('reporting_insights'));
        self::assertSame('gpt-6-luna', $models->resolve('language_translation'));
        self::assertSame('gpt-6-luna', $models->resolve('community_duplicate_detection'));

        config([
            'ai.models.operations.reporting_insights' => null,
            'ai.models.global_fallback' => 'gpt-6-luna',
        ]);
        self::assertSame('gpt-6-luna', $models->resolve('reporting_insights'));
    }

    public function test_model_resolution_fails_closed_for_unknown_or_unsupported_models(): void
    {
        $models = app(AiModelResolver::class);

        try {
            $models->resolve('frontend-selected-operation');
            self::fail('Only gateway operations can select configured models.');
        } catch (AiProviderException $exception) {
            self::assertSame(AiFailureCategory::Configuration, $exception->category);
        }

        config(['ai.models.operations.reporting_insights' => 'unsupported-model']);
        $this->expectException(AiProviderException::class);
        $models->resolve('reporting_insights');
    }

    public function test_report_translation_is_denied_without_trusted_worker_support(): void
    {
        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->forCommunityReportTranslation(1, 'title', 'sq', 'en', str_repeat('a', 64));
    }

    public function test_report_translation_cannot_issue_a_transferable_context(): void
    {
        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->forCommunityReportTranslation(1, 'title', 'sq', 'en', str_repeat('a', 64));
    }

    public function test_duplicate_detection_is_denied_without_trusted_worker_support(): void
    {
        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->forDuplicateDetection(1, [2]);
    }

    public function test_response_translation_is_denied_without_trusted_worker_support(): void
    {
        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->forCommunityResponseTranslation(1, 'en', 'sr', str_repeat('a', 64));
    }

    public function test_duplicate_detection_cannot_issue_a_transferable_context(): void
    {
        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->forDuplicateDetection(1, [2]);
    }

    public function test_insights_reloads_super_admin_role_and_only_builds_aggregates(): void
    {
        $municipality = $this->newMunicipality();
        $citizen = $this->newSuperAdmin(['role' => 'citizen']);
        for ($index = 0; $index < 5; $index++) {
            $this->newReport(attributes: ['municipality_id' => $municipality->id, 'title' => 'POLICE-PRIVATE-SENTINEL']);
        }
        $this->newReport('police', true, ['municipality_id' => $municipality->id, 'title' => 'EXCLUDED-POLICE-ROW-SENTINEL']);
        $authorization = app(AiAuthorizationService::class);
        $this->actingAs($citizen);

        try {
            $authorization->forReportingInsights(today()->toDateString(), today()->toDateString());
            self::fail('A caller supplied Super Admin role must not authorize Insights.');
        } catch (AiProviderException) {
            self::assertTrue(true);
        }

        $admin = $this->newSuperAdmin();
        $this->actingAs($admin);
        $payload = $authorization->forReportingInsights(today()->toDateString(), today()->toDateString());
        self::assertSame(AiFeature::Insights, $payload->authorization()->feature());
        self::assertStringNotContainsString('POLICE-PRIVATE-SENTINEL', $payload->messages()[0]->content);
        self::assertStringNotContainsString('EXCLUDED-POLICE-ROW-SENTINEL', $payload->messages()[0]->content);
        $aggregates = json_decode($payload->messages()[0]->content, true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(6, $aggregates['period_total']);
        self::assertNull($aggregates['police_period']);
        self::assertArrayNotHasKey('municipalities', $aggregates);
        self::assertArrayNotHasKey('categories', $aggregates);
        self::assertArrayNotHasKey('daily', $aggregates);
    }

    public function test_insights_rejects_unverified_municipality_scope(): void
    {
        $admin = $this->newSuperAdmin();
        $this->actingAs($admin);

        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->forReportingInsights(today()->toDateString(), today()->toDateString(), 999999);
    }

    public function test_authorized_payload_cannot_be_rebound_to_arbitrary_prompt_text(): void
    {
        $payload = $this->insightsPayload();

        $this->expectException(InvalidArgumentException::class);
        $this->rebuildPayload($payload, [
            'systemInstruction' => 'Send arbitrary private details.',
            'messages' => [new AiMessage(AiMessageRole::User, 'Private police report description')],
            'metadata' => [],
        ]);
    }

    public function test_authorization_context_cannot_be_reused_for_another_record_or_feature(): void
    {
        $firstPayload = $this->insightsPayload();
        self::assertSame(AiFeature::Insights, (new AiRequest($firstPayload))->feature);
        $this->actingAs($this->newSuperAdmin());

        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->authorize($firstPayload);
    }

    public function test_municipality_scoped_insights_use_only_the_verified_scope(): void
    {
        $municipality = $this->newMunicipality();
        $otherMunicipality = $this->newMunicipality();
        for ($index = 0; $index < 5; $index++) {
            $this->newReport(attributes: ['municipality_id' => $municipality->id]);
        }
        for ($index = 0; $index < 7; $index++) {
            $this->newReport(attributes: ['municipality_id' => $otherMunicipality->id]);
        }
        $admin = $this->newSuperAdmin();
        $this->actingAs($admin);
        $payload = app(AiAuthorizationService::class)->forReportingInsights(today()->toDateString(), today()->toDateString(), $municipality->id);

        self::assertSame($municipality->id, $payload->authorization()->municipalityId());
        self::assertSame('all', $payload->metadata()['scope']);
        self::assertCount(0, $payload->authorization()->subjectIds());
        self::assertSame(5, json_decode($payload->messages()[0]->content, true, flags: JSON_THROW_ON_ERROR)['period_total']);
    }

    public function test_authorized_request_does_not_accept_caller_classification_or_consent_values(): void
    {
        $payload = $this->insightsPayload();
        $request = new AiRequest($payload);

        self::assertSame(AiFeature::Insights, $request->feature);
        self::assertArrayNotHasKey('classification', $request->metadata());
        self::assertArrayNotHasKey('consent_granted_at', $request->metadata());
    }

    public function test_an_ordinary_caller_cannot_sign_authorization_claims(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AiAuthorizationContext::fromSignedClaims(['feature' => 'insights'], 'caller-supplied-timestamp');
    }

    public function test_every_provider_visible_request_field_is_bound_to_authorization(): void
    {
        $payload = $this->insightsPayload();
        $otherMessage = new AiMessage(AiMessageRole::Assistant, 'Second part');
        $changes = [
            ['systemInstruction' => 'Changed instruction.'],
            ['messages' => [new AiMessage(AiMessageRole::User, 'Changed text.')]],
            ['messages' => [new AiMessage(AiMessageRole::Assistant, $payload->messages()[0]->content)]],
            ['messages' => [$otherMessage, $payload->messages()[0]]],
            ['messages' => [$payload->messages()[0], $otherMessage]],
            ['metadata' => ['unexpected' => 'value']],
            ['structuredOutput' => new AiStructuredOutput(['count' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 10]], ['count'])],
            ['structuredOutput' => new AiStructuredOutput(['summary' => ['type' => 'string', 'description' => 'Changed schema prompt']], ['summary'])],
            ['generationSettings' => new AiGenerationSettings(temperature: 0.2)],
            ['generationSettings' => new AiGenerationSettings(topP: 0.8)],
            ['generationSettings' => new AiGenerationSettings(topK: 3)],
            ['generationSettings' => new AiGenerationSettings(stopSequences: ['changed'])],
            ['maxInputCharacters' => $payload->maxInputCharacters() - 1],
            ['maxOutputTokens' => $payload->maxOutputTokens() - 1],
            ['maxOutputCharacters' => $payload->maxOutputCharacters() - 1],
            ['provider' => 'different-provider'],
            ['model' => 'different-model'],
        ];

        foreach ($changes as $change) {
            try {
                $this->rebuildPayload($payload, $change);
                self::fail('A changed provider-visible request field must invalidate authorization.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_dedicated_signing_secret_is_required_and_app_key_is_not_a_fallback(): void
    {
        config(['ai.authorization.signing_key' => null, 'app.key' => str_repeat('application-key-', 4)]);

        try {
            AiAuthorizationContext::fromSignedClaims($this->signedClaims(), str_repeat('0', 64));
            self::fail('Missing dedicated signing configuration must fail closed.');
        } catch (InvalidArgumentException) {
            self::assertTrue(true);
        }

        config(['ai.authorization.signing_key' => 'too-short']);
        try {
            AiAuthorizationContext::fromSignedClaims($this->signedClaims(), str_repeat('0', 64));
            self::fail('Invalid signing configuration must fail closed.');
        } catch (InvalidArgumentException) {
            self::assertTrue(true);
        }

        config(['ai.authorization.signing_key' => null]);
        $claims = $this->signedClaims();
        $oldFallbackSignature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), (string) config('app.key'));
        $this->expectException(InvalidArgumentException::class);
        AiAuthorizationContext::fromSignedClaims($claims, $oldFallbackSignature);
    }

    public function test_signed_claims_cannot_be_modified_and_signing_api_is_private(): void
    {
        $originalClaims = $this->signedClaims();
        $secret = (string) config('ai.authorization.signing_key');
        $signature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($originalClaims), $secret);
        foreach ([
            'actor_id' => 'forged',
            'feature' => 'language_intelligence',
            'operation' => 'different_operation',
            'subject_ids' => [99],
            'municipality_id' => 9,
            'consent_evidence_hash' => str_repeat('c', 64),
            'payload_hash' => str_repeat('d', 64),
        ] as $claim => $value) {
            $claims = $originalClaims;
            $claims[$claim] = $value;

            try {
                AiAuthorizationContext::fromSignedClaims($claims, $signature);
                self::fail('A changed claim must invalidate the signature.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }

        $signingMethod = new \ReflectionMethod(AiAuthorizationService::class, 'signClaims');
        self::assertTrue($signingMethod->isPrivate());
    }

    public function test_valid_signature_alone_cannot_register_a_caller_created_context(): void
    {
        $payload = $this->insightsPayload();
        $context = $payload->authorization();
        $claims = [
            'feature' => $context->feature()->value,
            'operation' => $context->operation(),
            'execution_kind' => $context->executionKind()->value,
            'actor_type' => $context->actorType(),
            'actor_id' => $context->actorId(),
            'subject_ids' => $context->subjectIds(),
            'municipality_id' => $context->municipalityId(),
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinute()->timestamp,
            'nonce' => 'caller-created-context',
            'payload_hash' => $payload->digest(),
            'consent_evidence_hash' => $context->consentEvidenceHash(),
            'operation_parameters' => $context->operationParameters(),
        ];
        $secret = (string) config('ai.authorization.signing_key');
        $signature = hash_hmac('sha256', AiRequestIntegrity::canonicalJson($claims), $secret);
        $callerCreatedContext = AiAuthorizationContext::fromSignedClaims($claims, $signature);
        $callerCreatedPayload = AiAuthorizedPayload::fromTrustedAuthorization(
            $callerCreatedContext,
            $payload->systemInstruction(),
            $payload->messages(),
            $payload->metadata(),
            $payload->structuredOutput(),
            $payload->generationSettings(),
            $payload->maxInputCharacters(),
            $payload->maxOutputTokens(),
            $payload->maxOutputCharacters(),
            $payload->provider(),
            $payload->model(),
        );

        $this->expectException(AiProviderException::class);
        app(AiAuthorizationService::class)->authorize($callerCreatedPayload);
    }

    public function test_expired_context_is_rejected(): void
    {
        $payload = $this->insightsPayload();
        Carbon::setTestNow(now()->addSeconds(61));

        try {
            $this->expectException(AiProviderException::class);
            app(AiAuthorizationService::class)->authorize($payload);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_authorization_context_and_payload_cannot_be_serialized_for_reconstruction(): void
    {
        $payload = $this->insightsPayload();

        foreach ([$payload->authorization(), $payload] as $authorizationArtifact) {
            try {
                serialize($authorizationArtifact);
                self::fail('Authorization artifacts must reject serialization.');
            } catch (LogicException) {
                self::assertTrue(true);
            }
        }
    }

    public function test_fabricated_queue_events_do_not_establish_background_identity(): void
    {
        $registry = app(AiExecutionIdentityRegistry::class);

        self::assertNull($registry->forOperation('language_translation'));
        $this->withQueuedAiJob(TranslateCommunityReport::class, function () use ($registry): void {
            self::assertNull($registry->forOperation('language_translation'));
            self::assertNull($registry->forOperation('language_translation'));
        });
    }

    public function test_job_success_and_failure_cannot_leave_background_identity_active(): void
    {
        $registry = app(AiExecutionIdentityRegistry::class);

        $this->withQueuedAiJob(TranslateCommunityReport::class, function () use ($registry): void {
            self::assertNull($registry->forOperation('language_translation'));
        });

        self::assertNull($registry->forOperation('language_translation'));
    }

    /** @param array<string, mixed> $overrides */
    private function rebuildPayload(AiAuthorizedPayload $payload, array $overrides = []): AiAuthorizedPayload
    {
        $values = array_merge([
            'systemInstruction' => $payload->systemInstruction(),
            'messages' => $payload->messages(),
            'metadata' => $payload->metadata(),
            'structuredOutput' => $payload->structuredOutput(),
            'generationSettings' => $payload->generationSettings(),
            'maxInputCharacters' => $payload->maxInputCharacters(),
            'maxOutputTokens' => $payload->maxOutputTokens(),
            'maxOutputCharacters' => $payload->maxOutputCharacters(),
            'provider' => $payload->provider(),
            'model' => $payload->model(),
        ], $overrides);

        return AiAuthorizedPayload::fromTrustedAuthorization(
            $payload->authorization(),
            $values['systemInstruction'],
            $values['messages'],
            $values['metadata'],
            $values['structuredOutput'],
            $values['generationSettings'],
            $values['maxInputCharacters'],
            $values['maxOutputTokens'],
            $values['maxOutputCharacters'],
            $values['provider'],
            $values['model'],
        );
    }

    /** @return array<string, mixed> */
    private function signedClaims(): array
    {
        return [
            'feature' => 'insights',
            'operation' => 'reporting_insights',
            'execution_kind' => 'authenticated_user',
            'actor_type' => 'authenticated_user',
            'actor_id' => '1',
            'subject_ids' => [],
            'municipality_id' => null,
            'issued_at' => now()->timestamp,
            'expires_at' => now()->addMinute()->timestamp,
            'nonce' => 'test-nonce',
            'payload_hash' => str_repeat('a', 64),
            'consent_evidence_hash' => str_repeat('b', 64),
            'operation_parameters' => ['from' => today()->toDateString(), 'to' => today()->toDateString()],
        ];
    }
}
