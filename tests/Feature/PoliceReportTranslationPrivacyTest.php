<?php

namespace Tests\Feature;

use App\Jobs\TranslatePoliceReportField;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiPrivacyPolicy;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\AI\Gateway\AiRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PoliceReportTranslationPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'police_translation.enabled' => true,
            'police_translation.openai_enabled' => true,
            'ai.enabled' => true,
            'ai.openai.api_key' => 'fictional-test-key',
            'ai.authorization.signing_key' => hash('sha256', 'isolated police translation test key'),
            'ai.gateway.enabled_operations' => ['police_report_translation'],
            'ai.gateway.max_retries' => 0,
            'ai.features.language_intelligence.max_retries' => 0,
            'ai.models.operations.police_report_translation' => 'gpt-6-luna',
            'police_translation.supported_locales' => ['sq', 'sr', 'en', 'bs', 'tr'],
        ]);

        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('test-reservation-id');
        $quotaLimiter->shouldReceive('commit')->zeroOrMoreTimes();
        $quotaLimiter->shouldReceive('release')->zeroOrMoreTimes();
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
    }

    #[DataProvider('localeDirections')]
    public function test_consented_police_reports_translate_between_each_supported_locale(string $sourceLocale, string $targetLocale): void
    {
        $municipality = $this->municipality('PAIR-'.$sourceLocale.$targetLocale);
        $report = $this->policeReport($municipality, $sourceLocale, true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, $targetLocale);
        $translation = $targetLocale === 'sr' ? 'Измишљени превод пријаве.' : 'Fictional translated report.';
        $this->fakeOpenAiResponse($translation);

        $response = $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), ['target_locale' => 'tr']);

        $response->assertOk()->assertJsonPath('target_locale', $targetLocale)
            ->assertJsonPath('translations.description', $translation);
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'source_locale' => $sourceLocale,
            'target_locale' => $targetLocale,
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => $translation,
        ]);
        $this->assertSame('Fictional original report text.', $report->fresh()->description);
        Http::assertSent(static fn ($request): bool => $request->url() === 'https://api.openai.com/v1/responses'
            && $request->hasHeader('Authorization', 'Bearer fictional-test-key')
            && ($request->data()['model'] ?? null) === 'gpt-6-luna'
            && ($request->data()['store'] ?? null) === false);
        Http::assertSentCount(1);
    }

    public function test_freshly_submitted_checkbox_consent_is_persisted_and_authorizes_translation(): void
    {
        $municipality = $this->municipality('SUBMIT-THEN-TRANSLATE');
        $citizen = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $title = 'Fictional report title';
        $description = 'This is fictional report text for a consent regression test.';
        $titleTranslation = 'Titull i trilluar i raportit';
        $descriptionTranslation = 'Ky është tekst i trilluar raporti për test.';
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::sequence()
                ->push($this->openAiResponse($titleTranslation), 200)
                ->push($this->openAiResponse($descriptionTranslation), 200),
        ]);

        $submission = $this->actingAs($citizen)->post(route('police.reports.store'), [
            'category' => 'theft',
            'title' => $title,
            'description' => $description,
            'source_locale' => 'en',
            'municipality_id' => $municipality->id,
            'latitude' => 42.6629,
            'longitude' => 21.1655,
            'location_confirmed' => '1',
            'confirm_accuracy' => '1',
            'police_translation_consent' => '1',
            'attachments' => [UploadedFile::fake()->image('fictional-evidence.png')],
        ]);
        $report = PoliceReport::query()->latest('id')->firstOrFail();
        $submission->assertRedirect(route('police.reports.confirmation', ['report' => $report->reference]));

        $this->assertNotNull($report->police_ai_translation_consent_at);
        $this->assertDatabaseHas('police_reports', [
            'id' => $report->id,
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'police_original_locale' => 'en',
            'police_ai_translation_consent_at' => $report->police_ai_translation_consent_at->toDateTimeString(),
        ]);

        $this->actingAs($policeAdmin)
            ->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()
            ->assertJsonPath('translations.title', $titleTranslation)
            ->assertJsonPath('translations.description', $descriptionTranslation)
            ->assertJsonPath('target_locale', 'sq');

        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'source_locale' => 'en',
            'source_hash' => hash('sha256', $description),
            'target_locale' => 'sq',
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => $descriptionTranslation,
        ]);
        $this->assertSame($title, $report->fresh()->title);
        $this->assertSame($description, $report->fresh()->description);
        Http::assertSentCount(2);
    }

    public static function localeDirections(): iterable
    {
        $locales = ['sq', 'sr', 'en', 'bs', 'tr'];
        foreach ($locales as $sourceLocale) {
            foreach ($locales as $targetLocale) {
                if ($sourceLocale !== $targetLocale) {
                    yield $sourceLocale.' to '.$targetLocale => [$sourceLocale, $targetLocale];
                }
            }
        }
    }

    public function test_police_translation_rejects_serbian_latin_output(): void
    {
        $municipality = $this->municipality('SERBIAN-LATIN');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sr');
        $this->fakeOpenAiResponse('Ovo je prevod na srpski latinicom.');

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(503)->assertJsonPath('message', __('police.translation.unavailable', [], 'sr'));

        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report', 'content_id' => $report->id,
            'field' => 'description', 'provider' => 'openai', 'status' => 'failed',
        ]);
        $this->assertSame('Fictional original report text.', $report->fresh()->description);
        Http::assertSentCount(1);
    }

    public function test_police_translation_accepts_serbian_cyrillic_with_preserved_latin_names_addresses_and_identifiers(): void
    {
        $municipality = $this->municipality('SERBIAN-MIXED-SCRIPT');
        $source = 'Report by Alex Morgan at 12 Oak Street; vehicle AB-123-CD, reference PC-77.';
        $report = $this->policeReport($municipality, 'en', true, ['title' => '', 'description' => $source]);
        $policeAdmin = $this->policeAdmin($municipality, 'sr');
        $translation = 'Пријава се односи на Alex Morgan, 12 Oak Street, возило AB-123-CD и број PC-77.';
        $this->fakeOpenAiResponse($translation);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()
            ->assertJsonPath('translations.description', $translation);

        $this->assertSame($source, $report->fresh()->description);
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'status' => 'approved',
            'translated_text' => $translation,
        ]);
    }

    public function test_serbian_validation_rejects_predominantly_latin_translation_even_when_source_has_latin_terms(): void
    {
        $municipality = $this->municipality('SERBIAN-LATIN-MIXED');
        $source = 'Report by Alex Morgan at 12 Oak Street.';
        $report = $this->policeReport($municipality, 'en', true, ['title' => '', 'description' => $source]);
        $policeAdmin = $this->policeAdmin($municipality, 'sr');
        $this->fakeOpenAiResponse('Ovo je prevod na srpski. Alex Morgan je viđen na 12 Oak Street.');

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(503);

        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'status' => 'failed',
        ]);
        $this->assertSame($source, $report->fresh()->description);
    }

    public function test_police_translation_preserves_fictional_registration_and_reference_numbers(): void
    {
        $municipality = $this->municipality('IDENTIFIERS');
        $source = 'Raporti fiktiv 77 përmend automjetin AB-123-CD dhe numrin 9001.';
        $report = $this->policeReport($municipality, 'sq', true, ['title' => '', 'description' => $source]);
        $policeAdmin = $this->policeAdmin($municipality, 'en');
        $translation = 'Fictional report 77 records vehicle AB-123-CD and reference 9001.';
        $this->fakeOpenAiResponse($translation);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()->assertJsonPath('translations.description', $translation);

        $this->assertSame($source, $report->fresh()->description);
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report', 'content_id' => $report->id,
            'source_hash' => hash('sha256', $source), 'provider' => 'openai', 'status' => 'approved',
            'translated_text' => $translation,
        ]);
    }

    public function test_translation_prompt_preserves_fictional_names_addresses_dates_and_times(): void
    {
        $municipality = $this->municipality('PROTECTED-SPANS');
        $source = 'Raporti fiktiv i Alex Morgan, 12 Oak Street, datë 2026-10-24 në 19:45; automjeti AB-123-CD, referenca PC-77.';
        $report = $this->policeReport($municipality, 'sq', true, ['title' => '', 'description' => $source]);
        $policeAdmin = $this->policeAdmin($municipality, 'en');
        $translation = 'Fictional report by Alex Morgan at 12 Oak Street, 2026-10-24 at 19:45; vehicle AB-123-CD, reference PC-77.';
        $this->fakeOpenAiResponse($translation);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()->assertJsonPath('translations.description', $translation);

        $this->assertSame($source, $report->fresh()->description);
        Http::assertSent(static fn ($request): bool => str_contains(
            (string) ($request->data()['instructions'] ?? ''),
            'Keep personal names, addresses, dates, times, vehicle registration identifiers, and reference numbers unchanged',
        ));
    }

    public function test_missing_consent_keeps_original_and_does_not_send_report_text(): void
    {
        $municipality = $this->municipality('NO-CONSENT');
        $report = $this->policeReport($municipality, 'en', false, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse('Përkthim i trilluar.'), 200)]);

        $this->actingAs($policeAdmin)->get(route('police.reports.show', $report))
            ->assertOk()->assertSee(__('police.translation.consent_required', [], 'sq'))
            ->assertSee('Fictional original report text.');
        $this->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(409)->assertJsonPath('message', __('police.translation.consent_required', [], 'sq'));

        $this->assertSame('Fictional original report text.', $report->fresh()->description);
        $this->assertDatabaseCount('content_translations', 0);
        Http::assertNothingSent();
    }

    public function test_report_owner_can_grant_translation_consent_after_submission(): void
    {
        $municipality = $this->municipality('LATE-CONSENT');
        $owner = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $report = $this->policeReport($municipality, 'en', false, [
            'user_id' => $owner->id,
            'is_anonymous' => false,
        ]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.form.translation_consent_notice'))
            ->assertSee(__('police.translation.grant_consent_button'));
        $this->post(route('police.reports.translation.consent.grant', $report), [
            'accept_translation_consent' => '1',
        ])
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHas('success', __('police.translation.consent_granted'));

        $this->assertNotNull($report->fresh()->police_ai_translation_consent_at);
        Http::assertNothingSent();

        $this->fakeOpenAiResponse('Përkthim i trilluar.');
        $this->actingAs($policeAdmin)
            ->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()
            ->assertJsonPath('translations.description', 'Përkthim i trilluar.');
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'target_locale' => 'sq',
            'status' => 'approved',
            'translated_text' => 'Përkthim i trilluar.',
        ]);
        $this->assertSame('Fictional original report text.', $report->fresh()->description);
        $this->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee('Përkthim i trilluar.');
    }

    public function test_only_report_owner_can_grant_consent_and_confirmation_is_required(): void
    {
        $municipality = $this->municipality('LATE-CONSENT-AUTH');
        $owner = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $report = $this->policeReport($municipality, 'en', false, [
            'user_id' => $owner->id,
            'is_anonymous' => false,
        ]);
        Http::preventStrayRequests();

        $this->actingAs($owner)
            ->post(route('police.reports.translation.consent.grant', $report), [])
            ->assertSessionHasErrors('accept_translation_consent');
        $this->actingAs($otherCitizen)
            ->post(route('police.reports.translation.consent.grant', $report), [
                'accept_translation_consent' => '1',
            ])
            ->assertForbidden();

        $this->assertNull($report->fresh()->police_ai_translation_consent_at);
        Http::assertNothingSent();
    }

    public function test_anonymous_report_owner_can_grant_consent_using_tracking_credentials(): void
    {
        $municipality = $this->municipality('ANON-LATE-CONSENT');
        $trackingCode = 'FICTIONAL-12345678';
        $report = $this->policeReport($municipality, 'en', false, [
            'reference' => 'PC-2026-ANONLATE1234',
            'is_anonymous' => true,
            'anonymous_tracking_hash' => Hash::make($trackingCode),
        ]);
        Http::preventStrayRequests();

        $this->post(route('police.reports.track.verify'), [
            'reference' => $report->reference,
            'tracking_code' => $trackingCode,
        ])
            ->assertOk()
            ->assertSee(__('police.translation.grant_consent_button'));
        $this->post(route('police.reports.track.translation-consent.grant'), [
            'reference' => $report->reference,
            'tracking_code' => $trackingCode,
            'accept_translation_consent' => '1',
        ])
            ->assertRedirect(route('police.reports.track'))
            ->assertSessionHas('success', __('police.translation.consent_granted'));

        $this->assertNotNull($report->fresh()->police_ai_translation_consent_at);
        Http::assertNothingSent();
    }

    public function test_revoked_consent_is_revalidated_before_provider_execution(): void
    {
        $municipality = $this->municipality('REVOKED');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $this->actingAs($policeAdmin);
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse('Përkthim i trilluar.'), 200)]);
        $job = new TranslatePoliceReportField($report->id, 'description', 'en', 'sq');
        $authorization = app(AiAuthorizationService::class);
        $sourceHash = hash('sha256', $report->description);
        $payload = app(AiExecutionIdentityRegistry::class)->withinPoliceTranslationJob(
            $job,
            fn () => $authorization->forPoliceReportTranslation($report->id, 'description', 'en', 'sq', $sourceHash),
        );
        $report->update(['police_ai_translation_consent_at' => null]);

        try {
            app(AiPrivacyPolicy::class)->authorize(new AiRequest($payload));
            $this->fail('Revoked consent must invalidate the authorization proof.');
        } catch (AiProviderException $exception) {
            $this->assertSame(AiFailureCategory::PolicyDenied, $exception->category);
        }

        Http::assertNothingSent();
    }

    public function test_authorized_staff_can_revoke_police_consent_without_changing_community_consent_or_translation_history(): void
    {
        $municipality = $this->municipality('REVOKE-CONSENT');
        $report = $this->policeReport($municipality, 'en', true, [
            'ai_processing_consent_at' => now()->subDay(),
        ]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $translation = ContentTranslation::query()->create([
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'source_locale' => 'en',
            'target_locale' => 'sq',
            'source_hash' => hash('sha256', $report->description),
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => 'Përkthim i trilluar.',
            'approved_at' => now(),
        ]);
        $communityConsent = $report->ai_processing_consent_at->toIso8601String();

        $this->actingAs($policeAdmin)->from(route('police.reports.show', $report))
            ->post(route('police.reports.translation.consent.revoke', $report), ['confirm_revocation' => '1'])
            ->assertRedirect(route('police.reports.show', $report))
            ->assertSessionHas('success', __('police.translation.consent_revoked'));

        Http::preventStrayRequests();
        $this->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(409)
            ->assertJsonPath('message', __('police.translation.consent_required'));

        $this->assertNull($report->fresh()->police_ai_translation_consent_at);
        $this->assertSame($communityConsent, $report->fresh()->ai_processing_consent_at->toIso8601String());
        $this->assertSame($translation->translated_text, $translation->fresh()->translated_text);
        $this->assertSame($report->description, $report->fresh()->description);
    }

    public function test_consent_revocation_requires_confirmation_and_report_authorization(): void
    {
        $municipality = $this->municipality('REVOKE-AUTH-A');
        $otherMunicipality = $this->municipality('REVOKE-AUTH-B');
        $report = $this->policeReport($municipality, 'en', true);
        $authorizedAdmin = $this->policeAdmin($municipality, 'en');
        $unassignedStaff = User::factory()->create([
            'role' => 'police_staff',
            'municipality_id' => $municipality->id,
            'is_active' => true,
        ]);
        $otherMunicipalityAdmin = $this->policeAdmin($otherMunicipality, 'en');

        $this->actingAs($authorizedAdmin)
            ->post(route('police.reports.translation.consent.revoke', $report), [])
            ->assertSessionHasErrors('confirm_revocation');
        $this->actingAs($unassignedStaff)
            ->post(route('police.reports.translation.consent.revoke', $report), ['confirm_revocation' => '1'])
            ->assertForbidden();
        $this->actingAs($otherMunicipalityAdmin)
            ->post(route('police.reports.translation.consent.revoke', $report), ['confirm_revocation' => '1'])
            ->assertForbidden();

        $this->assertNotNull($report->fresh()->police_ai_translation_consent_at);
    }

    public function test_report_owner_can_revoke_consent_from_the_report_page(): void
    {
        $municipality = $this->municipality('REVOKE-OWNER');
        $owner = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $report = $this->policeReport($municipality, 'en', true, [
            'user_id' => $owner->id,
            'is_anonymous' => false,
        ]);

        $this->actingAs($owner)->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee(__('police.translation.consent_management_title'))
            ->assertSee(__('police.translation.revoke_confirmation'));
        $this->post(route('police.reports.translation.consent.revoke', $report), ['confirm_revocation' => '1'])
            ->assertRedirect();

        $this->assertNull($report->fresh()->police_ai_translation_consent_at);
    }

    public function test_revocation_during_provider_request_prevents_translation_from_being_saved(): void
    {
        $municipality = $this->municipality('REVOKE-IN-FLIGHT');
        $source = 'Fictional original report text.';
        $report = $this->policeReport($municipality, 'en', true, ['title' => '', 'description' => $source]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $providerCallbackRan = false;
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/responses' => function () use ($report, &$providerCallbackRan): Response {
                $providerCallbackRan = true;
                $report->fresh()->forceFill(['police_ai_translation_consent_at' => null])->save();

                return Http::response($this->openAiResponse('Përkthim i trilluar.'), 200);
            },
        ]);

        $response = $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), []);

        $this->assertNull($report->fresh()->police_ai_translation_consent_at);
        $this->assertSame(503, $response->status(), $response->getContent());
        $this->assertSame($source, $report->fresh()->description);
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'status' => 'failed',
            'translated_text' => null,
        ]);
        $this->assertTrue($providerCallbackRan, 'The mocked provider callback should simulate an in-flight request.');
    }

    public function test_saved_openai_translation_is_reused_without_a_second_request(): void
    {
        $municipality = $this->municipality('CACHED');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $savedTranslation = 'Përkthim i ruajtur.';
        ContentTranslation::query()->create([
            'content_type' => 'police_report', 'content_id' => $report->id, 'field' => 'description',
            'source_locale' => 'en', 'target_locale' => 'sq', 'source_hash' => hash('sha256', $report->description),
            'provider' => 'openai', 'status' => 'approved', 'translated_text' => $savedTranslation,
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse('Should not run.'), 200)]);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()->assertJsonPath('cached', true)->assertJsonPath('translations.description', $savedTranslation);

        Http::assertNothingSent();
    }

    public function test_duplicate_generation_is_blocked_by_the_report_locale_source_lock(): void
    {
        $municipality = $this->municipality('LOCKED');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $generationKey = 'police-openai-translation:'.$report->id.':sq:'.hash('sha256', hash('sha256', $report->description));
        $heldLock = Cache::lock($generationKey, 120);
        $this->assertTrue($heldLock->get());
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse('Përkthim i trilluar.'), 200)]);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(409)->assertJsonPath('message', __('police.translation.processing', [], 'sq'));

        $this->assertDatabaseCount('content_translations', 0);
        Http::assertNothingSent();
        $heldLock->release();
    }

    public function test_stale_openai_translation_is_not_displayed_for_changed_source_text(): void
    {
        $municipality = $this->municipality('STALE-CACHE');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        ContentTranslation::query()->create([
            'content_type' => 'police_report', 'content_id' => $report->id, 'field' => 'description',
            'source_locale' => 'en', 'target_locale' => 'sq', 'source_hash' => hash('sha256', 'old fictional report text'),
            'provider' => 'openai', 'status' => 'approved', 'translated_text' => 'Stale translated content.',
        ]);

        $this->actingAs($policeAdmin)->get(route('police.reports.show', $report))
            ->assertOk()->assertSee('Fictional original report text.')
            ->assertDontSee('Stale translated content.');
    }

    public function test_stored_field_translation_remains_visible_after_dashboard_refresh(): void
    {
        $municipality = $this->municipality('PARTIAL-REFRESH');
        $report = $this->policeReport($municipality, 'en', true);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $translatedDescription = 'Përshkrimi i përkthyer dhe i ruajtur.';
        ContentTranslation::query()->create([
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'source_locale' => 'en',
            'target_locale' => 'sq',
            'source_hash' => hash('sha256', $report->description),
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => $translatedDescription,
        ]);

        $this->actingAs($policeAdmin)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee($translatedDescription)
            ->assertSee($report->title);
        $this->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee($translatedDescription)
            ->assertSee($report->title);

        $this->assertSame('Fictional original report text.', $report->fresh()->description);
        $this->assertSame($translatedDescription, ContentTranslation::query()
            ->where('content_id', $report->id)
            ->where('field', 'description')
            ->value('translated_text'));
    }

    public function test_partial_saved_translation_keeps_translated_fields_visible_and_other_fields_original(): void
    {
        $municipality = $this->municipality('PARTIAL-FIELDS');
        $report = $this->policeReport($municipality, 'en', true, [
            'title' => 'Fictional original title.',
            'location_description' => 'Fictional original location.',
            'additional_context' => 'Fictional original context.',
        ]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $translatedTitle = 'Titull i përkthyer i trilluar.';
        $translatedDescription = 'Përshkrim i përkthyer i trilluar.';
        ContentTranslation::query()->create([
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'title',
            'source_locale' => 'en',
            'target_locale' => 'sq',
            'source_hash' => hash('sha256', $report->title),
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => $translatedTitle,
        ]);
        ContentTranslation::query()->create([
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'source_locale' => 'en',
            'target_locale' => 'sq',
            'source_hash' => hash('sha256', $report->description),
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => $translatedDescription,
        ]);

        $this->actingAs($policeAdmin)
            ->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee($translatedTitle)
            ->assertSee($translatedDescription)
            ->assertSee('Fictional original location.')
            ->assertSee('Fictional original context.');
    }

    public function test_partial_cached_translation_reuses_saved_field_and_generates_missing_fields(): void
    {
        $municipality = $this->municipality('PARTIAL-CACHE');
        $report = $this->policeReport($municipality, 'en', true, [
            'title' => 'Fictional report title.',
            'location_description' => 'Fictional report location.',
            'additional_context' => 'Fictional report context.',
        ]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $savedTitleTranslation = 'Titull i përkthyer dhe i ruajtur.';
        $generatedTranslation = 'Përkthim i ri i trilluar.';
        ContentTranslation::query()->create([
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'title',
            'source_locale' => 'en',
            'target_locale' => 'sq',
            'source_hash' => hash('sha256', $report->title),
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => $savedTitleTranslation,
        ]);
        $this->fakeOpenAiResponse($generatedTranslation);

        $this->actingAs($policeAdmin)
            ->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()
            ->assertJsonPath('translations.title', $savedTitleTranslation)
            ->assertJsonPath('translations.description', $generatedTranslation)
            ->assertJsonPath('translations.location_description', $generatedTranslation)
            ->assertJsonPath('translations.additional_context', $generatedTranslation);

        $this->assertDatabaseCount('content_translations', 4);
        $this->assertSame('Fictional report title.', $report->fresh()->title);
        $this->assertSame('Fictional original report text.', $report->fresh()->description);
        Http::assertSentCount(3);
    }

    public function test_unauthorized_users_cannot_open_police_report_page_with_saved_translation(): void
    {
        $municipality = $this->municipality('TRANSLATION-READ-AUTH');
        $otherMunicipality = $this->municipality('TRANSLATION-READ-AUTH-OTHER');
        $report = $this->policeReport($municipality, 'en', true);
        ContentTranslation::query()->create([
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'source_locale' => 'en',
            'target_locale' => 'sq',
            'source_hash' => hash('sha256', $report->description),
            'provider' => 'openai',
            'status' => 'approved',
            'translated_text' => 'Fictional private translation.',
        ]);
        $unauthorizedUsers = [
            $this->policeAdmin($otherMunicipality, 'sq'),
            User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]),
            User::factory()->create(['role' => 'citizen', 'is_active' => true]),
            User::factory()->create(['role' => 'super_admin', 'is_active' => true]),
        ];

        foreach ($unauthorizedUsers as $user) {
            $this->actingAs($user)
                ->get(route('police.reports.show', $report))
                ->assertForbidden()
                ->assertDontSee('Fictional private translation.');
        }
    }

    public function test_successfully_generated_translation_is_stored_before_dashboard_displays_it(): void
    {
        $municipality = $this->municipality('GENERATED-REFRESH');
        $report = $this->policeReport($municipality, 'en', true, [
            'title' => '',
            'location_description' => null,
            'additional_context' => null,
        ]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $translatedDescription = 'Përshkrimi i gjeneruar dhe i ruajtur.';
        $this->fakeOpenAiResponse($translatedDescription);

        $this->actingAs($policeAdmin)
            ->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()
            ->assertJsonPath('translations.description', $translatedDescription);
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report',
            'content_id' => $report->id,
            'field' => 'description',
            'target_locale' => 'sq',
            'status' => 'approved',
            'translated_text' => $translatedDescription,
        ]);

        $this->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee($translatedDescription);
        $this->get(route('police.reports.show', $report))
            ->assertOk()
            ->assertSee($translatedDescription);

        $this->assertSame('Fictional original report text.', $report->fresh()->description);
        Http::assertSentCount(1);
    }

    public function test_failed_translation_can_be_retried_without_creating_a_duplicate_record(): void
    {
        $municipality = $this->municipality('RETRY');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        Http::preventStrayRequests();
        Http::fake([
            'https://api.openai.com/v1/responses' => Http::sequence()
                ->push(['error' => ['code' => 'server_error']], 503)
                ->push($this->openAiResponse('Përkthim i trilluar.'), 200),
        ]);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(503)->assertJsonPath('message', __('police.translation.unavailable', [], 'sq'));
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report', 'content_id' => $report->id,
            'field' => 'description', 'provider' => 'openai', 'status' => 'failed',
        ]);

        $this->postJson(route('police.reports.translation.store', $report), [])
            ->assertOk()->assertJsonPath('translations.description', 'Përkthim i trilluar.');

        $this->assertDatabaseCount('content_translations', 1);
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'police_report', 'content_id' => $report->id,
            'field' => 'description', 'provider' => 'openai', 'status' => 'approved',
        ]);
        Http::assertSentCount(2);
    }

    public function test_dashboard_locale_controls_translation_and_client_cannot_select_a_model_or_locale(): void
    {
        $municipality = $this->municipality('DASHBOARD-LOCALE');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sr');
        $this->fakeOpenAiResponse('Измишљени превод пријаве.');

        $this->actingAs($policeAdmin)->get(route('police.reports.show', $report))
            ->assertOk()->assertSee(__('police.translation.loading', [], 'sr'))
            ->assertDontSee('police-translation-locale');
        $this->postJson(route('police.reports.translation.store', $report), [
            'target_locale' => 'tr',
            'source_locale' => 'tr',
            'model' => 'attacker-model',
        ])
            ->assertOk()->assertJsonPath('target_locale', 'sr')
            ->assertJsonPath('translations.description', 'Измишљени превод пријаве.');
        Http::assertSent(static fn ($request): bool => ($request->data()['model'] ?? null) === 'gpt-6-luna');
    }

    public function test_translation_is_unavailable_while_the_feature_flags_are_disabled(): void
    {
        $municipality = $this->municipality('DISABLED');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        config(['police_translation.enabled' => false]);
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse('Përkthim i trilluar.'), 200)]);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(503)->assertJsonPath('message', __('police.translation.not_configured', [], 'sq'));
        Http::assertNothingSent();
    }

    public function test_openai_provider_flag_remains_required_even_when_the_master_flag_is_enabled(): void
    {
        $municipality = $this->municipality('OPENAI-FLAG-REQUIRED');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        config([
            'police_translation.enabled' => true,
            'police_translation.openai_enabled' => false,
        ]);
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse('Përkthim i trilluar.'), 200)]);

        $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertStatus(503)
            ->assertJsonPath('message', __('police.translation.not_configured', [], 'sq'));

        Http::assertNothingSent();
    }

    public function test_only_assigned_police_staff_can_translate_and_other_roles_are_denied(): void
    {
        $municipality = $this->municipality('AUTH-A');
        $otherMunicipality = $this->municipality('AUTH-B');
        $report = $this->policeReport($municipality, 'en', true, ['title' => '']);
        $otherPoliceAdmin = $this->policeAdmin($otherMunicipality, 'sq');
        $communityAdmin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse('Përkthim i trilluar.'), 200)]);

        $this->actingAs($otherPoliceAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertForbidden();
        $this->actingAs($communityAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertForbidden();
        $this->actingAs($superAdmin)->postJson(route('police.reports.translation.store', $report), [])
            ->assertForbidden();
        $this->actingAs($citizen)->postJson(route('police.reports.translation.store', $report), [])
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertDatabaseCount('content_translations', 0);
    }

    public function test_translation_logs_and_browser_errors_do_not_contain_report_text(): void
    {
        $municipality = $this->municipality('NO-LOG-CONTENT');
        $source = 'FICTIONAL-SECRET-CONTENT-734';
        $report = $this->policeReport($municipality, 'en', true, ['title' => '', 'description' => $source]);
        $policeAdmin = $this->policeAdmin($municipality, 'sq');
        $logger = Log::spy();
        $this->fakeOpenAiResponse('Përkthim i trilluar 734.');

        $response = $this->actingAs($policeAdmin)->postJson(route('police.reports.translation.store', $report), []);

        $response->assertOk();
        $logger->shouldHaveReceived('log')->withArgs(static function (string $level, string $message, array $context) use ($source): bool {
            return ! str_contains(json_encode($context, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), $source)
                && ! str_contains($message, $source);
        });
        $this->assertStringNotContainsString($source, $response->getContent());
    }

    private function fakeOpenAiResponse(string $translation): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response($this->openAiResponse($translation), 200)]);
    }

    /** @return array<string, mixed> */
    private function openAiResponse(string $translation): array
    {
        return [
            'status' => 'completed',
            'output' => [[
                'type' => 'message',
                'content' => [[
                    'type' => 'output_text',
                    'text' => json_encode(['translation' => $translation], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                ]],
            ]],
            'usage' => ['input_tokens' => 5, 'output_tokens' => 4, 'total_tokens' => 9],
        ];
    }

    private function municipality(string $code): Municipality
    {
        return Municipality::query()->create([
            'code' => $code,
            'name_sq' => $code,
            'name_sr' => $code,
            'name_en' => $code,
            'is_active' => true,
        ]);
    }

    private function policeAdmin(Municipality $municipality, string $locale): User
    {
        return User::factory()->create([
            'role' => 'police_admin',
            'municipality_id' => $municipality->id,
            'preferred_locale' => $locale,
            'is_active' => true,
        ]);
    }

    private function policeReport(Municipality $municipality, string $sourceLocale, bool $consented, array $attributes = []): PoliceReport
    {
        return PoliceReport::query()->create(array_merge([
            'reference' => fake()->unique()->bothify('PC-2026-????????????'),
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'category' => 'theft',
            'title' => 'Fictional police report',
            'description' => 'Fictional original report text.',
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'status' => PoliceReport::STATUS_SUBMITTED,
            'police_original_locale' => $sourceLocale,
            'police_ai_translation_consent_at' => $consented ? now()->subMinute() : null,
        ], $attributes));
    }
}
