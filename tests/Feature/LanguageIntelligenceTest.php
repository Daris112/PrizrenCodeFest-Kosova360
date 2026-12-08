<?php

namespace Tests\Feature;

use App\Jobs\TranslateCommunityReport;
use App\Jobs\TranslateCommunityResponse;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\TranslationGlossaryTerm;
use App\Models\User;
use App\Services\AI\Gateway\AiExecutionIdentityRegistry;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\Language\TranslationService;
use App\Support\SupportedLocale;
use Database\Seeders\CommunityReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LanguageIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config([
            'ai.enabled' => true,
            'ai.translation.enabled' => true,
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'isolated-test-key',
            'ai.authorization.signing_key' => hash('sha256', 'translation-test-key'),
            'ai.gateway.enabled_operations' => ['language_translation'],
            'ai.models.operations.language_translation' => 'gpt-6-luna',
        ]);
        Http::preventStrayRequests();
        $this->mock(AiQuotaLimiter::class, function ($mock): void {
            $mock->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('isolated-reservation');
            $mock->shouldReceive('commit')->zeroOrMoreTimes();
            $mock->shouldReceive('release')->zeroOrMoreTimes();
        });
        app(CommunityReferenceSeeder::class)->run();
    }

    public function test_municipal_staff_can_approve_a_translation_for_their_community_report(): void
    {
        [, $report, $translation, $staff] = $this->reviewFixture();

        $this->actingAs($staff)->patch(route('language-intelligence.approve', $translation), [
            'translated_text' => 'Approved translation text',
        ])->assertRedirect();

        $this->assertDatabaseHas('content_translations', [
            'id' => $translation->id,
            'translated_text' => 'Approved translation text',
            'status' => 'approved',
            'reviewer_id' => $staff->id,
        ]);
        $this->assertDatabaseHas('police_reports', ['id' => $report->id, 'title' => 'Community source title']);
    }

    public function test_municipal_translation_review_page_lists_only_the_staff_municipality(): void
    {
        [$municipality, $report, , $staff] = $this->reviewFixture();
        $otherMunicipality = Municipality::query()->where('id', '!=', $municipality->id)->firstOrFail();
        $otherReport = PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'category' => 'damaged-roads',
            'title' => 'Other municipality private title',
            'description' => 'Other municipality private description.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'municipality_id' => $otherMunicipality->id,
        ]);
        ContentTranslation::create([
            'content_type' => 'community_report',
            'content_id' => $otherReport->id,
            'field' => 'title',
            'source_locale' => 'sq',
            'target_locale' => 'en',
            'source_hash' => hash('sha256', $otherReport->title),
            'generated_translation' => 'Private generated text',
            'status' => 'needs_review',
            'provider' => 'openai',
        ]);

        $this->actingAs($staff)->get(route('language-intelligence.index'))
            ->assertOk()
            ->assertSee($report->reference)
            ->assertDontSee('Other municipality private title')
            ->assertDontSee('Private generated text');
    }

    public function test_translation_dashboard_filters_and_glossary_include_all_supported_locales(): void
    {
        [$municipality, $report, $translation, $staff] = $this->reviewFixture();
        $translation->update(['target_locale' => 'bs']);

        $this->actingAs($staff)->get(route('language-intelligence.index', [
            'source_locale' => 'sq',
            'target_locale' => 'bs',
            'status' => 'needs_review',
        ]))->assertOk()
            ->assertSee($report->reference)
            ->assertSee('Bosanski')
            ->assertSee('Türkçe');

        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'municipal_admin', 'municipality_id' => $municipality->id])->save();
        $this->actingAs($admin)->get(route('language-intelligence.index'))
            ->assertOk()
            ->assertSee('Bosanski')
            ->assertSee('Türkçe');
    }

    public function test_translation_review_is_scoped_to_the_staff_municipality(): void
    {
        [$municipality, , $translation] = $this->reviewFixture();
        $otherMunicipality = Municipality::query()->where('id', '!=', $municipality->id)->firstOrFail();
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $otherMunicipality->id])->save();

        $this->actingAs($staff)->patch(route('language-intelligence.approve', $translation), [
            'translated_text' => 'Should not be saved',
        ])->assertNotFound();

        $this->assertDatabaseHas('content_translations', ['id' => $translation->id, 'status' => 'needs_review']);
    }

    public function test_police_report_is_never_sent_to_the_translation_provider(): void
    {
        $report = PoliceReport::create([
            'reference' => 'PR-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'category' => 'theft',
            'title' => 'Police source title',
            'description' => 'Sensitive police details.',
            'status' => PoliceReport::STATUS_SUBMITTED,
            'is_anonymous' => true,
        ]);
        app()->call([new TranslateCommunityReport($report->id, false, 'sr'), 'handle']);

        $this->assertDatabaseCount('content_translations', 0);
        Http::assertNothingSent();
    }

    public function test_community_report_without_recorded_consent_is_not_sent_for_translation(): void
    {
        $report = PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'category' => 'damaged-roads',
            'title' => 'Private community source title',
            'description' => 'Private community source description.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
        ]);
        $dispatchJob = new TranslateCommunityReport($report->id);
        app()->call([$dispatchJob, 'handle']);

        $this->assertDatabaseCount('content_translations', 0);
        Http::assertNothingSent();
    }

    public function test_community_report_translation_uses_authorized_gateway_and_glossary(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $report = PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'community_original_locale' => null,
            'category' => 'damaged-roads',
            'title' => 'Road issue',
            'description' => 'Road blocked.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'ai_processing_consent_at' => now(),
        ]);
        TranslationGlossaryTerm::create([
            'source_locale' => 'en', 'target_locale' => 'sq',
            'source_term' => 'Road issue', 'translated_term' => 'Rrugë problem', 'is_active' => true,
        ]);
        $responses = Http::sequence()->push([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"locale":"en-US","confidence":0.6}']]]],
        ]);
        foreach (['sq', 'sr', 'bs', 'tr'] as $targetLocale) {
            foreach (['title', 'description'] as $field) {
                $responses->push([
                    'status' => 'completed',
                    'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['translation' => $this->translationFixture($targetLocale, $field)], JSON_UNESCAPED_UNICODE)]]]],
                ]);
            }
        }
        Http::fake(['https://api.openai.com/v1/responses' => $responses]);
        app()->call([new TranslateCommunityReport($report->id), 'handle']);
        foreach (['sq', 'sr', 'en', 'bs', 'tr'] as $targetLocale) {
            if ($targetLocale !== 'en') {
                app()->call([new TranslateCommunityReport($report->id, false, $targetLocale), 'handle']);
            }
        }

        Http::assertSentCount(9);
        $this->assertSame('en', $report->fresh()->community_original_locale);
        $this->assertDatabaseHas('content_translations', ['content_id' => $report->id, 'target_locale' => 'sq', 'status' => 'needs_review']);
        foreach (['sq', 'sr', 'bs', 'tr'] as $targetLocale) {
            $generated = ContentTranslation::query()->where('content_id', $report->id)
                ->where('field', 'description')->where('target_locale', $targetLocale)->value('generated_translation');
            $this->assertSame($this->translationFixture($targetLocale, 'description'), $generated);
        }
        Http::assertSent(fn (Request $request): bool => $request['model'] === 'gpt-6-luna'
            && str_contains((string) data_get($request->data(), 'input.0.content'), 'Rrugë problem')
            && ! str_contains(json_encode($request->data()), $report->reference));
    }

    public function test_supported_locale_normalization_accepts_english_aliases_and_rejects_unknown_values(): void
    {
        foreach (['en' => 'en', 'eng' => 'en', 'English' => 'en', 'en-US' => 'en', 'en_GB' => 'en'] as $input => $expected) {
            $this->assertSame($expected, SupportedLocale::normalize($input));
        }

        $this->assertNull(SupportedLocale::normalize(null));
        $this->assertNull(SupportedLocale::normalize('unknown'));
        $this->assertSame(['en', 'eng', 'en-US', 'en-GB', 'en-us', 'en-gb', 'en_US', 'en_GB'], SupportedLocale::storageAliases('en'));
        $this->assertSame('rom-x-kos', SupportedLocale::normalize('romani'));
        $this->assertSame('rom-x-kos', SupportedLocale::normalize('rom_X_kos'));
        $this->assertSame('rom-x-kos', SupportedLocale::normalize('rom'));
        $this->assertNull(SupportedLocale::normalize('ro'));
        $directions = [];
        foreach (SupportedLocale::CODES as $sourceLocale) {
            foreach (array_diff(SupportedLocale::CODES, [$sourceLocale]) as $targetLocale) {
                $directions[] = $sourceLocale.'>'.$targetLocale;
            }
        }
        $this->assertCount(30, $directions);
        $this->assertContains('rom-x-kos>sq', $directions);
        $this->assertContains('tr>rom-x-kos', $directions);
    }

    public function test_mocked_detection_response_normalizes_the_kosovo_romani_locale(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill([
            'title' => 'Fictional source text for locale normalization test',
            'description' => 'Fictional report text; this test does not assess Romani fluency.',
            'community_original_locale' => null,
            'ai_processing_consent_at' => now(),
        ])->save();
        $sourceHash = hash('sha256', $report->title."\n".$report->description);
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'locale' => 'romani',
                'confidence' => 0.92,
            ], JSON_THROW_ON_ERROR)]]]],
        ])]);

        $locale = app(AiExecutionIdentityRegistry::class)->withinTranslationJob(
            new TranslateCommunityReport($report->id),
            fn (): ?string => app(TranslationService::class)->detectCommunityReportLocale($report->id, $sourceHash),
        );

        $this->assertSame('rom-x-kos', $locale);
        Http::assertSentCount(1);
    }

    public function test_romani_translation_rejects_an_unchanged_source_text(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill([
            'community_original_locale' => 'en',
            'description' => 'The road is blocked near the public park.',
            'ai_processing_consent_at' => now(),
        ])->save();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'translation' => 'The road is blocked near the public park.',
            ], JSON_THROW_ON_ERROR)]]]],
        ])]);

        try {
            app(AiExecutionIdentityRegistry::class)->withinTranslationJob(
                new TranslateCommunityReport($report->id, false, 'rom-x-kos'),
                fn (): string => app(TranslationService::class)->translateCommunityReportField(
                    $report->id,
                    'description',
                    'The road is blocked near the public park.',
                    'en',
                    'rom-x-kos',
                ),
            );
            self::fail('An unchanged source string must not be accepted as a Romani translation.');
        } catch (AiProviderException $exception) {
            $this->assertSame(AiFailureCategory::InvalidResponse, $exception->category);
        }

        Http::assertSentCount(1);
        $this->assertDatabaseCount('content_translations', 1);
        $this->assertDatabaseHas('content_translations', [
            'content_id' => $report->id,
            'target_locale' => 'en',
            'status' => 'needs_review',
        ]);
    }

    public function test_romani_directional_glossary_terms_reach_the_authorized_translation_gateway(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill([
            'community_original_locale' => 'en',
            'title' => 'Road 12 is blocked.',
            'description' => 'The road is blocked.',
            'ai_processing_consent_at' => now(),
        ])->save();
        TranslationGlossaryTerm::create([
            'source_locale' => 'en', 'target_locale' => 'rom-x-kos',
            'source_term' => 'road', 'translated_term' => 'drom', 'is_active' => true,
        ]);
        Http::fake(['https://api.openai.com/v1/responses' => Http::sequence()
            ->push([
                'status' => 'completed',
                'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                    'translation' => 'Drom 12 si phandlo.',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]]]],
            ])
            ->push([
                'status' => 'completed',
                'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                    'translation' => 'O drom si phandlo.',
                ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]]]],
            ])]);

        app()->call([new TranslateCommunityReport($report->id, false, 'rom-x-kos'), 'handle']);

        Http::assertSentCount(2);
        Http::assertSent(fn (Request $request): bool => $request['model'] === 'gpt-6-luna'
            && str_contains($request['input'][0]['content'], '"source":"road"')
            && str_contains($request['input'][0]['content'], '"target":"drom"'));
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'community_report', 'content_id' => $report->id,
            'field' => 'description', 'source_locale' => 'en', 'target_locale' => 'rom-x-kos',
            'generated_translation' => 'O drom si phandlo.', 'status' => 'needs_review',
        ]);
    }

    public function test_unknown_source_language_marks_requested_romani_translation_unavailable(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill([
            'community_original_locale' => null,
            'ai_processing_consent_at' => now(),
        ])->save();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'locale' => 'unknown',
                'confidence' => 0.2,
            ], JSON_THROW_ON_ERROR)]]]],
        ])]);

        app()->call([new TranslateCommunityReport($report->id, false, 'rom-x-kos'), 'handle']);

        Http::assertSentCount(1);
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'community_report',
            'content_id' => $report->id,
            'field' => 'title',
            'source_locale' => null,
            'target_locale' => 'rom-x-kos',
            'status' => 'failed',
            'error_code' => 'source_language_unknown',
        ]);
        $this->assertDatabaseMissing('content_translations', [
            'content_id' => $report->id,
            'target_locale' => 'rom-x-kos',
            'status' => 'needs_review',
        ]);
    }

    #[DataProvider('longReportLanguageSources')]
    public function test_long_report_text_with_numbers_and_punctuation_is_detected_for_each_language(
        string $sourceLocale,
        string $detectedLocale,
        string $title,
        string $description,
    ): void {
        [, $report] = $this->reviewFixture();
        $description = str_repeat($description.' ', 8);
        $report->forceFill([
            'title' => $title,
            'description' => $description,
            'community_original_locale' => null,
            'ai_processing_consent_at' => now(),
        ])->save();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'locale' => $detectedLocale,
                'confidence' => 0.92,
            ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]]]],
        ])]);
        $identity = app(AiExecutionIdentityRegistry::class);

        $locale = $identity->withinTranslationJob(new TranslateCommunityReport($report->id), fn (): ?string => app(TranslationService::class)
            ->detectCommunityReportLocale($report->id, hash('sha256', $title."\n".$description)));

        $this->assertSame($sourceLocale, $locale);
        Http::assertSentCount(1);
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function longReportLanguageSources(): array
    {
        return [
            'Albanian' => ['sq', 'sqi', 'Rruga 12 është e bllokuar!', 'Rruga është e bllokuar pranë parkut publik dhe shenja R-26-17 mungon.'],
            'Serbian' => ['sr', 'srp', 'Пут 12 је блокиран!', 'Пут је блокиран код јавног парка и недостаје ознака R-26-17.'],
            'English' => ['en', 'English', 'Road 12 is blocked!', 'Road 12 is blocked near the public park and sign R-26-17 is missing.'],
            'Bosnian' => ['bs', 'bos', 'Cesta 12 je blokirana!', 'Cesta je blokirana blizu javnog parka i nedostaje znak R-26-17.'],
            'Turkish' => ['tr', 'tr-TR', '12 numaralı yol kapalı!', '12 numaralı yol halka açık parkın yakınında kapalı ve R-26-17 işareti eksik.'],
        ];
    }

    public function test_public_summary_translation_sends_only_staff_approved_public_text(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $report = PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'community_original_locale' => 'sq',
            'category' => 'damaged-roads',
            'title' => 'Confidential private title',
            'description' => 'Confidential private description.',
            'public_title' => 'Reviewed public title',
            'public_description' => 'Reviewed public description.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'is_public' => true,
            'public_approved_at' => now(),
            'ai_processing_consent_at' => now(),
        ]);
        Http::preventStrayRequests();
        $responses = Http::sequence();
        foreach (['en', 'sr', 'bs', 'tr'] as $targetLocale) {
            foreach (['title', 'description'] as $field) {
                $responses->push([
                    'status' => 'completed',
                    'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                        'translation' => $this->translationFixture($targetLocale, $field),
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]]]],
                ]);
            }
        }
        Http::fake(['https://api.openai.com/v1/responses' => $responses]);

        foreach (['en', 'sr', 'bs', 'tr'] as $targetLocale) {
            app()->call([new TranslateCommunityReport($report->id, true, $targetLocale), 'handle']);
        }

        Http::assertSentCount(8);
        Http::assertSent(fn (Request $request): bool => str_contains(json_encode($request->data()), 'Reviewed public')
            && ! str_contains(json_encode($request->data()), 'Confidential private')
            && ! str_contains(json_encode($request->data()), $report->reference));
        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'community_report', 'content_id' => $report->id,
            'field' => 'public_description', 'target_locale' => 'en', 'status' => 'needs_review',
        ]);
        $this->assertDatabaseCount('content_translations', 8);
    }

    #[DataProvider('communityTranslationDirections')]
    public function test_community_report_translation_saves_all_other_supported_languages(
        string $sourceLocale,
        array $targetLocales,
    ): void {
        [, $report] = $this->reviewFixture();
        $report->forceFill([
            'community_original_locale' => $sourceLocale,
            'title' => 'Fictional title in '.$sourceLocale,
            'description' => 'Fictional report description in '.$sourceLocale.'.',
            'ai_processing_consent_at' => now(),
        ])->save();
        $responses = Http::sequence();
        foreach ($targetLocales as $targetLocale) {
            foreach (['title', 'description'] as $field) {
                $responses->push([
                    'status' => 'completed',
                    'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['translation' => $this->translationFixture($targetLocale, $field)], JSON_UNESCAPED_UNICODE)]]]],
                ]);
            }
        }
        Http::fake(['https://api.openai.com/v1/responses' => $responses]);

        foreach ($targetLocales as $targetLocale) {
            app()->call([new TranslateCommunityReport($report->id, false, $targetLocale), 'handle']);
        }

        foreach ($targetLocales as $targetLocale) {
            foreach (['title', 'description'] as $field) {
                $this->assertDatabaseHas('content_translations', [
                    'content_type' => 'community_report',
                    'content_id' => $report->id,
                    'field' => $field,
                    'source_locale' => $sourceLocale,
                    'target_locale' => $targetLocale,
                    'status' => 'needs_review',
                ]);
            }
        }
        Http::assertSentCount(10);
    }

    public static function communityTranslationDirections(): array
    {
        return [
            'Albanian source' => ['sq', ['sr', 'en', 'bs', 'tr', 'rom-x-kos']],
            'Serbian source' => ['sr', ['sq', 'en', 'bs', 'tr', 'rom-x-kos']],
            'English source' => ['en', ['sq', 'sr', 'bs', 'tr', 'rom-x-kos']],
            'Bosnian source' => ['bs', ['sq', 'sr', 'en', 'tr', 'rom-x-kos']],
            'Turkish source' => ['tr', ['sq', 'sr', 'en', 'bs', 'rom-x-kos']],
            'Kosovo Romani source' => ['rom-x-kos', ['sq', 'sr', 'en', 'bs', 'tr']],
        ];
    }

    private function translationFixture(string $locale, string $field): string
    {
        return match ($locale) {
            'sr' => $field === 'title' ? 'Пријава пута' : 'Пут је оштећен и потребна је поправка.',
            'bs' => $field === 'title' ? 'Prijava ceste' : 'Cesta je oštećena i potrebna je popravka.',
            'tr' => $field === 'title' ? 'Yol bildirimi' : 'Çukur büyüdü; ışıklar söndü, güvenli geçiş için çözüm gerekiyor.',
            'sq' => $field === 'title' ? 'Njoftim për rrugën' : 'Rruga është dëmtuar dhe duhet riparuar.',
            'rom-x-kos' => '[Mock Romani draft pending linguistic review]',
            default => $field === 'title' ? 'Road report' : 'The road is damaged and needs repair.',
        };
    }

    public function test_community_response_without_parent_consent_is_not_sent_for_translation(): void
    {
        [, $report, , $staff] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => null])->save();
        $response = $report->updates()->create([
            'new_status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
            'description' => 'The municipal team has received your report.',
            'staff_user_id' => $staff->id,
            'is_internal' => false,
            'action' => 'status',
        ]);

        app()->call([new TranslateCommunityResponse($response->id, 'en'), 'handle']);

        $this->assertDatabaseMissing('content_translations', ['content_type' => 'community_response', 'content_id' => $response->id]);
        Http::assertNothingSent();
    }

    public function test_report_consent_is_rechecked_before_provider_execution(): void
    {
        $report = PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'community_original_locale' => null,
            'category' => 'damaged-roads',
            'title' => 'Community source title',
            'description' => 'Community source description.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'ai_processing_consent_at' => now(),
        ]);
        $this->mock(AiQuotaLimiter::class, function ($mock) use ($report): void {
            $mock->shouldReceive('consume')->once()->andReturnUsing(function () use ($report): string {
                $report->forceFill(['ai_processing_consent_at' => null])->save();

                return 'consent-revoked-reservation';
            });
            $mock->shouldReceive('release')->once();
            $mock->shouldNotReceive('commit');
        });

        app()->call([new TranslateCommunityReport($report->id, false, 'sr'), 'handle']);

        Http::assertNothingSent();
    }

    public function test_gateway_quota_rejection_prevents_translation_request(): void
    {
        [, $report, , $staff] = $this->reviewFixture();
        $owner = User::factory()->create(['preferred_locale' => 'sr']);
        $report->forceFill([
            'user_id' => $owner->id,
            'ai_processing_consent_at' => now(),
            'community_original_locale' => 'en',
        ])->save();
        $response = $report->updates()->create([
            'new_status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
            'description' => 'The municipal team received your report.',
            'staff_user_id' => $staff->id,
            'is_internal' => false,
            'action' => 'status',
        ]);
        $this->mock(AiQuotaLimiter::class, function ($mock): void {
            $mock->shouldReceive('consume')->once()->andThrow(new AiProviderException(AiFailureCategory::RateLimited));
        });

        app()->call([new TranslateCommunityResponse($response->id, 'en'), 'handle']);

        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'community_response', 'content_id' => $response->id, 'status' => 'failed',
        ]);
        Http::assertNothingSent();
    }

    public function test_malformed_translation_is_not_saved_as_successful(): void
    {
        [, $report, , $staff] = $this->reviewFixture();
        $owner = User::factory()->create(['preferred_locale' => 'sr']);
        $report->forceFill(['user_id' => $owner->id, 'ai_processing_consent_at' => now()])->save();
        $response = $report->updates()->create([
            'new_status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
            'description' => 'The municipal team received your report.',
            'staff_user_id' => $staff->id,
            'is_internal' => false,
            'action' => 'status',
        ]);
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":""}']]]],
        ])]);

        app()->call([new TranslateCommunityResponse($response->id, 'en'), 'handle']);

        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'community_response', 'content_id' => $response->id,
            'status' => 'failed', 'generated_translation' => null,
        ]);
        Http::assertSentCount(1);
    }

    public function test_existing_response_translation_is_reused_without_a_provider_request(): void
    {
        [, $report, , $staff] = $this->reviewFixture();
        $owner = User::factory()->create(['preferred_locale' => 'sr']);
        $report->forceFill(['user_id' => $owner->id, 'ai_processing_consent_at' => now()])->save();
        $response = $report->updates()->create([
            'new_status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
            'description' => 'The municipal team received your report.',
            'staff_user_id' => $staff->id,
            'is_internal' => false,
            'action' => 'status',
        ]);
        $translation = ContentTranslation::create([
            'content_type' => 'community_response',
            'content_id' => $response->id,
            'field' => 'response',
            'source_locale' => 'en',
            'target_locale' => 'sr',
            'source_hash' => hash('sha256', $response->description),
            'generated_translation' => 'Previously generated translation.',
            'status' => 'needs_review',
            'provider' => 'openai',
        ]);

        app()->call([new TranslateCommunityResponse($response->id, 'en'), 'handle']);

        $this->assertDatabaseHas('content_translations', [
            'id' => $translation->id, 'generated_translation' => 'Previously generated translation.', 'status' => 'needs_review',
        ]);
        Http::assertNothingSent();
    }

    public function test_failed_community_report_translation_can_be_retried_without_creating_a_duplicate_row(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => now()])->save();
        $translation = ContentTranslation::create([
            'content_type' => 'community_report',
            'content_id' => $report->id,
            'field' => 'title',
            'source_locale' => 'sq',
            'target_locale' => 'sr',
            'source_hash' => hash('sha256', $report->title),
            'status' => 'failed',
            'error_code' => 'translation_unavailable',
            'provider' => 'openai',
        ]);
        $responses = Http::sequence();
        foreach (['sr', 'en', 'bs', 'tr'] as $targetLocale) {
            foreach (['title', 'description'] as $field) {
                $responses->push([
                    'status' => 'completed',
                    'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['translation' => $this->translationFixture($targetLocale, $field)], JSON_UNESCAPED_UNICODE)]]]],
                ]);
            }
        }
        Http::fake(['https://api.openai.com/v1/responses' => $responses]);

        app()->call([new TranslateCommunityReport($report->id, false, 'sr'), 'handle']);

        $translation->refresh();
        $this->assertSame('needs_review', $translation->status);
        $this->assertSame($this->translationFixture('sr', 'title'), $translation->generated_translation);
        $this->assertDatabaseCount('content_translations', 3);
        Http::assertSentCount(2);
    }

    public function test_retrying_failed_target_preserves_completed_target_translations(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => now(), 'community_original_locale' => 'en'])->save();
        $existing = ContentTranslation::create([
            'content_type' => 'community_report', 'content_id' => $report->id, 'field' => 'title',
            'source_locale' => 'en', 'target_locale' => 'sr', 'source_hash' => hash('sha256', $report->title),
            'generated_translation' => 'Постојећи превод', 'status' => 'needs_review', 'provider' => 'openai',
        ]);
        Http::fake(['https://api.openai.com/v1/responses' => Http::sequence()
            ->push(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":"Existing description translation."}']]]]])]);

        app()->call([new TranslateCommunityReport($report->id, false, 'sr'), 'handle']);

        $this->assertSame('Постојећи превод', $existing->fresh()->generated_translation);
        $this->assertDatabaseCount('content_translations', 3);
        Http::assertSentCount(1);
    }

    public function test_queued_target_retries_pending_field_and_preserves_other_target_translation(): void
    {
        [, $report, $existingTranslation] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => now(), 'community_original_locale' => 'sq'])->save();
        $pendingTranslation = ContentTranslation::create([
            'content_type' => 'community_report', 'content_id' => $report->id, 'field' => 'title',
            'source_locale' => 'sq', 'target_locale' => 'bs', 'source_hash' => hash('sha256', $report->title),
            'status' => 'pending', 'provider' => 'openai',
        ]);
        $responses = Http::sequence();
        foreach (['title', 'description'] as $field) {
            $responses->push([
                'status' => 'completed',
                'output' => [['type' => 'message', 'content' => [[
                    'type' => 'output_text',
                    'text' => json_encode(['translation' => $this->translationFixture('bs', $field)], JSON_UNESCAPED_UNICODE),
                ]]]],
            ]);
        }
        Http::fake(['https://api.openai.com/v1/responses' => $responses]);

        app()->call([new TranslateCommunityReport($report->id, false, 'bs'), 'handle']);

        $this->assertSame('needs_review', $pendingTranslation->fresh()->status);
        $this->assertSame($this->translationFixture('bs', 'title'), $pendingTranslation->fresh()->generated_translation);
        $this->assertSame('AI draft title', $existingTranslation->fresh()->generated_translation);
        $this->assertSame(1, ContentTranslation::query()->where('content_id', $report->id)
            ->where('field', 'title')->where('target_locale', 'bs')->count());
        Http::assertSentCount(2);
    }

    public function test_failed_title_translation_does_not_block_description_and_can_be_retried_alone(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => now(), 'community_original_locale' => 'en'])->save();
        Http::fake(['https://api.openai.com/v1/responses' => Http::sequence()
            ->push(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":"Prijava puta"}']]]]])
            ->push(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":"Опис пута је оштећен и треба га поправити."}']]]]])
            ->push(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":"Пријава пута"}']]]]])]);

        app()->call([new TranslateCommunityReport($report->id, false, 'sr'), 'handle']);

        $this->assertDatabaseHas('content_translations', [
            'content_id' => $report->id, 'field' => 'title', 'target_locale' => 'sr', 'status' => 'failed',
        ]);
        $description = ContentTranslation::query()->where('content_id', $report->id)
            ->where('field', 'description')->where('target_locale', 'sr')->firstOrFail();
        $this->assertSame('needs_review', $description->status);
        $savedDescription = $description->generated_translation;
        app()->call([new TranslateCommunityReport($report->id, false, 'sr'), 'handle']);

        $this->assertDatabaseHas('content_translations', [
            'content_id' => $report->id, 'field' => 'title', 'target_locale' => 'sr', 'status' => 'needs_review',
        ]);
        $this->assertSame($savedDescription, $description->fresh()->generated_translation);
        Http::assertSentCount(3);
    }

    public function test_report_translation_dispatches_independent_target_jobs(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => now(), 'community_original_locale' => 'en'])->save();
        Queue::fake([TranslateCommunityReport::class]);

        app()->call([new TranslateCommunityReport($report->id), 'handle']);

        Queue::assertPushed(TranslateCommunityReport::class, 5);
        Queue::assertPushed(TranslateCommunityReport::class, fn (TranslateCommunityReport $job): bool => $job->targetLocale === 'sr');
    }

    public function test_database_queue_worker_processes_a_fictional_translation_job_on_sqlite(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => now(), 'community_original_locale' => 'en'])->save();
        config([
            'queue.default' => 'database',
            'queue.connections.database.connection' => null,
            'queue.connections.database.queue' => 'default',
        ]);
        Http::fake(['https://api.openai.com/v1/responses' => Http::sequence()
            ->push(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":"Пријава пута"}']]]]])
            ->push(['status' => 'completed', 'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":"Пут је оштећен и потребна је поправка."}']]]]])]);

        TranslateCommunityReport::dispatch($report->id, false, 'sr');
        Artisan::call('queue:work', [
            'connection' => 'database', '--once' => true, '--queue' => 'default', '--sleep' => 0, '--tries' => 1,
        ]);

        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'community_report', 'content_id' => $report->id,
            'field' => 'title', 'target_locale' => 'sr', 'status' => 'needs_review',
        ]);
        $this->assertDatabaseCount('jobs', 0);
        Http::assertSentCount(2);
    }

    public function test_retryable_provider_failure_is_released_to_the_queue_after_recording_failed_language_pair(): void
    {
        [, $report] = $this->reviewFixture();
        $report->forceFill(['ai_processing_consent_at' => now()])->save();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response(['error' => ['code' => 'server_error']], 503)]);

        try {
            app()->call([new TranslateCommunityReport($report->id, false, 'sr'), 'handle']);
            self::fail('A retryable provider exception should reach Laravel queue handling.');
        } catch (AiProviderException $exception) {
            self::assertTrue($exception->retryable);
            self::assertSame(AiFailureCategory::TemporaryFailure, $exception->category);
        }

        $this->assertDatabaseHas('content_translations', [
            'content_type' => 'community_report',
            'content_id' => $report->id,
            'field' => 'title',
            'target_locale' => 'sr',
            'status' => 'failed',
        ]);
        Http::assertSentCount(1);
    }

    public function test_translated_community_response_requires_approval_before_email_queueing(): void
    {
        [, $report, , $staff] = $this->reviewFixture();
        $owner = User::factory()->create(['preferred_locale' => 'sr']);
        $report->forceFill(['user_id' => $owner->id, 'ai_processing_consent_at' => now()])->save();
        $response = $report->updates()->create([
            'new_status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
            'description' => 'The municipal team has received your report.',
            'staff_user_id' => $staff->id,
            'is_internal' => false,
            'action' => 'status',
        ]);
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"translation":"Municipal team received your report."}']]]],
        ])]);
        config(['mail.report_response_delivery_enabled' => true]);

        app()->call([new TranslateCommunityResponse($response->id, 'en'), 'handle']);
        $translation = ContentTranslation::query()->where('content_type', 'community_response')->firstOrFail();

        $this->assertDatabaseMissing('report_response_email_deliveries', ['police_report_update_id' => $response->id]);
        $this->actingAs($staff)->patch(route('language-intelligence.approve', $translation), [
            'translated_text' => 'Opštinski tim je primio vašu prijavu.',
        ])->assertRedirect();

        $this->assertDatabaseHas('report_response_email_deliveries', [
            'police_report_update_id' => $response->id,
            'language' => 'sr',
            'status' => 'queued',
        ]);
        Http::assertSent(fn (Request $request): bool => $request['model'] === 'gpt-6-luna');
    }

    /** @return array{Municipality, PoliceReport, ContentTranslation, User} */
    private function reviewFixture(): array
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $report = PoliceReport::create([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'community_original_locale' => 'sq',
            'category' => 'damaged-roads',
            'title' => 'Community source title',
            'description' => 'Community source description.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
        ]);
        $translation = ContentTranslation::create([
            'content_type' => 'community_report',
            'content_id' => $report->id,
            'field' => 'title',
            'source_locale' => 'sq',
            'target_locale' => 'en',
            'source_hash' => hash('sha256', $report->title),
            'generated_translation' => 'AI draft title',
            'status' => 'needs_review',
            'provider' => 'openai',
        ]);
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $municipality->id])->save();

        return [$municipality, $report, $translation, $staff];
    }
}
