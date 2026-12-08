<?php

namespace Tests\Feature;

use App\Jobs\DetectCommunityReportDuplicates;
use App\Jobs\TranslateCommunityReport;
use App\Models\CommunityCategory;
use App\Models\CommunityDuplicateMatch;
use App\Models\CommunityIssueGroup;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\CivicRewardsService;
use App\Services\DuplicateDetectionService;
use App\Services\SemanticSimilarityService;
use App\Support\SupportedLocale;
use Database\Seeders\CommunityReferenceSeeder;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CommunityDuplicateIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        app(CommunityReferenceSeeder::class)->run();
        app(MunicipalitySeeder::class)->run();
    }

    public function test_duplicate_detection_only_considers_community_reports(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $source = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Road damage near the market');
        $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_POLICE, 'Road damage near the market');

        app(DuplicateDetectionService::class)->detect($source);

        $this->assertDatabaseCount('community_duplicate_matches', 0);
    }

    public function test_duplicate_detection_keeps_local_scoring_without_ai_consent(): void
    {
        config(['ai.enabled' => true, 'duplicate-detection.ai_enabled' => true, 'ai.openai.api_key' => 'test-openai-key']);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $source = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near the public market');
        $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near the public market');
        $this->mock(SemanticSimilarityService::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('compare');
        });

        app(DuplicateDetectionService::class)->detect($source);

        $this->assertDatabaseHas('community_duplicate_matches', [
            'municipality_id' => $municipality->id,
            'semantic_score' => null,
            'ai_status' => 'consent_not_given',
            'review_status' => 'pending',
        ]);
    }

    public function test_semantic_comparison_receives_only_reports_with_recorded_consent(): void
    {
        config(['ai.enabled' => true, 'duplicate-detection.ai_enabled' => true, 'ai.openai.api_key' => 'test-openai-key']);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $source = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near the public market', true);
        $consentingCandidate = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near the public market', true);
        $nonConsentingCandidate = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near the public market');
        $this->mock(SemanticSimilarityService::class, function (MockInterface $mock) use ($source, $consentingCandidate): void {
            $mock->shouldReceive('compare')
                ->once()
                ->withArgs(static fn (PoliceReport $comparedSource, array $candidates): bool => $comparedSource->id === $source->id
                    && count($candidates) === 1
                    && $candidates[0]->id === $consentingCandidate->id)
                ->andReturn(['scores' => [0 => 0.85], 'status' => 'completed']);
        });

        app(DuplicateDetectionService::class)->detect($source);

        $consentingMatch = CommunityDuplicateMatch::query()
            ->where(fn ($query) => $query->where('report_id', $source->id)->where('candidate_report_id', $consentingCandidate->id))
            ->orWhere(fn ($query) => $query->where('report_id', $consentingCandidate->id)->where('candidate_report_id', $source->id))
            ->firstOrFail();
        $nonConsentingMatch = CommunityDuplicateMatch::query()
            ->where(fn ($query) => $query->where('report_id', $source->id)->where('candidate_report_id', $nonConsentingCandidate->id))
            ->orWhere(fn ($query) => $query->where('report_id', $nonConsentingCandidate->id)->where('candidate_report_id', $source->id))
            ->firstOrFail();

        $this->assertSame('completed', $consentingMatch->ai_status);
        $this->assertSame('consent_not_given', $nonConsentingMatch->ai_status);
        $this->assertNull($nonConsentingMatch->semantic_score);
    }

    public function test_background_duplicate_detection_uses_openai_and_remains_reviewable(): void
    {
        $this->enableDuplicateGateway();
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"matches":[{"index":0,"similarity":0.9}]}']]]],
        ])]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $source = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Broken road near market', true);
        $candidate = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near market', true);
        $source->update(['description' => 'Road is broken at 44 Example Avenue. Call 555-010-2200.']);
        $candidate->update(['description' => 'Road surface is damaged along Example Avenue.']);
        app()->call([new DetectCommunityReportDuplicates($source->id), 'handle']);

        $match = CommunityDuplicateMatch::query()->firstOrFail();
        $this->assertSame('completed', $match->ai_status);
        $this->assertSame('pending', $match->review_status);
        $this->assertSame(2, PoliceReport::query()->count());
        $this->assertSame(0, CommunityIssueGroup::query()->count());
        Http::assertSent(fn (Request $request): bool => $request['model'] === 'gpt-6-luna'
            && ! str_contains(json_encode($request->data()), '44 Example Avenue')
            && ! str_contains(json_encode($request->data()), '555-010-2200')
            && ! str_contains(json_encode($request->data()), $source->reference));
    }

    public function test_duplicate_consent_is_revalidated_before_provider_execution(): void
    {
        $this->enableDuplicateGateway();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $source = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near market', true);
        $candidate = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Road damage near market', true);
        $this->mock(AiQuotaLimiter::class, function ($mock) use ($candidate): void {
            $mock->shouldReceive('consume')->once()->andReturnUsing(function () use ($candidate): string {
                $candidate->forceFill(['ai_processing_consent_at' => null])->save();

                return 'consent-revoked-reservation';
            });
            $mock->shouldReceive('release')->once();
            $mock->shouldNotReceive('commit');
        });

        app()->call([new DetectCommunityReportDuplicates($source->id), 'handle']);

        $match = CommunityDuplicateMatch::query()->firstOrFail();
        $this->assertSame('consent_not_given', $match->ai_status);
        $this->assertNull($match->semantic_score);
        Http::assertNothingSent();
    }

    public function test_duplicate_quota_rejection_keeps_deterministic_matching(): void
    {
        $this->enableDuplicateGateway();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $source = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road near market', true);
        $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Road damage near market', true);
        $this->mock(AiQuotaLimiter::class, function ($mock): void {
            $mock->shouldReceive('consume')->once()->andThrow(new AiProviderException(AiFailureCategory::RateLimited));
        });

        app()->call([new DetectCommunityReportDuplicates($source->id), 'handle']);

        $this->assertDatabaseHas('community_duplicate_matches', [
            'ai_status' => 'rate_limited', 'semantic_score' => null, 'review_status' => 'pending',
        ]);
        Http::assertNothingSent();
    }

    public function test_identical_report_pair_reuses_cached_ai_score(): void
    {
        $this->enableDuplicateGateway();
        config(['duplicate-detection.minimum_score' => 1.1]);
        Http::fake(['https://api.openai.com/v1/responses' => Http::response([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"matches":[{"index":0,"similarity":0.9}]}']]]],
        ])]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $source = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged road issue', true);
        $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Road damage issue', true);
        $job = new DetectCommunityReportDuplicates($source->id);

        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);

        Http::assertSentCount(1);
        $this->assertDatabaseCount('community_duplicate_matches', 0);
    }

    public function test_super_admin_receives_aggregate_only_duplicate_intelligence(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $first = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Sensitive private title one');
        $second = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Sensitive private title two');
        CommunityDuplicateMatch::query()->create([
            'municipality_id' => $municipality->id,
            'report_id' => min($first->id, $second->id),
            'candidate_report_id' => max($first->id, $second->id),
            'overall_score' => 0.6,
            'similarity_level' => 'medium',
            'review_status' => 'pending',
        ]);
        $superAdmin = User::factory()->create();
        $superAdmin->forceFill(['role' => 'super_admin'])->save();

        $this->actingAs($superAdmin)->get('/admin/duplicate-intelligence')
            ->assertNotFound()
            ->assertDontSee('Sensitive private title one')
            ->assertDontSee('Sensitive private title two');
    }

    public function test_municipal_duplicate_dashboard_does_not_expose_other_municipality_matches(): void
    {
        $prishtina = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $peja = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $first = $this->report($citizen, $peja, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Peja private report one');
        $second = $this->report($citizen, $peja, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Peja private report two');
        CommunityDuplicateMatch::query()->create([
            'municipality_id' => $peja->id,
            'report_id' => min($first->id, $second->id),
            'candidate_report_id' => max($first->id, $second->id),
            'overall_score' => 0.6,
            'similarity_level' => 'medium',
            'review_status' => 'pending',
        ]);
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $prishtina->id])->save();

        $this->actingAs($staff)->get('/admin/duplicate-intelligence')
            ->assertNotFound()
            ->assertDontSee('Peja private report one')
            ->assertDontSee('Peja private report two');
    }

    public function test_public_suggestions_use_approved_summaries_and_report_ai_unavailability(): void
    {
        config(['ai.enabled' => false, 'duplicate-detection.ai_enabled' => false]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create();
        $otherCitizen = User::factory()->create(['role' => 'citizen']);
        $this->report($otherCitizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Private account holder 123456789');
        $publicReport = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Public approved road issue', true);
        $publicReport->forceFill([
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Reviewed public road concern',
            'public_description' => 'A reviewed public description of damaged road sections near the central market.',
            'public_location_description' => 'Near the central market',
        ])->save();
        $policeReport = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_POLICE, 'Confidential police report marker');
        $policeReport->forceFill([
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Confidential police report marker',
            'public_description' => 'Confidential police report description marker.',
        ])->save();
        $citizen->forceFill(['role' => 'citizen'])->save();

        Http::preventStrayRequests();
        $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), [
            'use_ai' => true,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => 'Damaged road near central market',
            'description' => 'A damaged public road section near the central market requires municipal repairs and safety review.',
        ])->assertOk()->assertJsonFragment(['title' => 'Reviewed public road concern'])
            ->assertJsonPath('ai_status', 'unavailable')
            ->assertJsonPath('status_message', __('duplicate_intelligence.ai_unavailable'))
            ->assertDontSee('Private account holder 123456789')
            ->assertDontSee('Confidential police report marker');
        Http::assertNothingSent();
    }

    public function test_submission_suggestions_include_only_the_citizens_own_private_reports(): void
    {
        config(['ai.enabled' => false, 'duplicate-detection.ai_enabled' => false]);
        Queue::fake([TranslateCommunityReport::class, DetectCommunityReportDuplicates::class]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $ownReport = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Fictional broken road by the park');
        $privateReport = $this->report($otherCitizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Other citizen confidential road report');
        $input = [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => $ownReport->title,
            'description' => $ownReport->description,
        ];

        $response = $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), $input)
            ->assertOk()
            ->assertJsonCount(1, 'suggestions')
            ->assertJsonPath('suggestions.0.reference', $ownReport->reference)
            ->assertJsonPath('suggestions.0.title', $ownReport->title)
            ->assertJsonPath('suggestions.0.url', route('community.reports.show', $ownReport));

        $this->assertStringNotContainsString($privateReport->reference, $response->getContent());
        $this->assertStringNotContainsString($privateReport->title, $response->getContent());

        $submissionKey = (string) Str::uuid();
        $this->post(route('community.reports.store'), [
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'municipality_id' => $municipality->id,
            'title' => $input['title'],
            'description' => $input['description'],
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => $submissionKey,
            'duplicate_check_token' => $response->json('check_token'),
            'duplicate_warning_acknowledged' => '1',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $newReport = PoliceReport::query()->where('submission_key', $submissionKey)->firstOrFail();
        $match = CommunityDuplicateMatch::query()->where('warning_report_id', $newReport->id)->firstOrFail();
        $this->assertSame($ownReport->id, $match->report_id);
        $this->assertNotNull($match->citizen_warned_at);
        $this->assertNotNull($match->citizen_proceeded_at);
    }

    public function test_duplicate_warning_cannot_be_bypassed_without_acknowledgement(): void
    {
        config(['ai.enabled' => false, 'duplicate-detection.ai_enabled' => false]);
        Queue::fake([TranslateCommunityReport::class, DetectCommunityReportDuplicates::class]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen']);
        $existing = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Fictional public road damage near the park');
        $existing->forceFill([
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Fictional public road damage near the park',
            'public_description' => $existing->description,
        ])->save();
        $input = [
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'municipality_id' => $municipality->id,
            'title' => $existing->public_title,
            'description' => $existing->public_description,
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => (string) Str::uuid(),
        ];
        $check = $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => $input['title'],
            'description' => $input['description'],
        ])->assertOk()->assertJsonCount(1, 'suggestions');

        $this->post(route('community.reports.store'), $input + [
            'duplicate_warning_acknowledged' => '1',
        ])->assertRedirect()->assertSessionHasErrors('duplicate_check_token');

        $this->post(route('community.reports.store'), $input + [
            'duplicate_check_token' => $check->json('check_token'),
            'duplicate_warning_acknowledged' => '0',
        ])->assertRedirect()->assertSessionHasErrors('duplicate_warning_acknowledged');

        $this->assertDatabaseCount('police_reports', 1);
        $this->assertDatabaseCount('community_duplicate_matches', 0);
    }

    public function test_citizen_can_submit_without_a_match_and_repeated_requests_do_not_create_duplicates(): void
    {
        config(['ai.enabled' => false, 'duplicate-detection.ai_enabled' => false]);
        Queue::fake([TranslateCommunityReport::class, DetectCommunityReportDuplicates::class]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($citizen)->get(route('community.reports.create'))->assertOk();
        $submissionKey = (string) Str::uuid();
        $check = $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => 'A damaged road near the city park',
            'description' => 'A road section near the city park is broken and requires municipal attention.',
        ])->assertOk()->assertJsonCount(0, 'suggestions');

        $data = [
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'municipality_id' => $municipality->id,
            'title' => 'A damaged road near the city park',
            'description' => 'A road section near the city park is broken and requires municipal attention.',
            'report_language' => 'English',
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => $submissionKey,
            'duplicate_check_token' => $check->json('check_token'),
            'duplicate_warning_acknowledged' => '0',
        ];
        $this->assertNotNull(app(DuplicateDetectionService::class)->verifySubmissionCheck(
            $data['duplicate_check_token'], $data, $citizen,
        ));

        $this->post(route('community.reports.store'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('community.reports.store'), $data)->assertRedirect();

        $this->assertDatabaseCount('police_reports', 1);
        Queue::assertPushed(TranslateCommunityReport::class);
        Queue::assertPushed(DetectCommunityReportDuplicates::class);
        $this->assertDatabaseCount('community_duplicate_matches', 0);
        $this->get(route('community.reports.index'))->assertOk()->assertDontSee(__('duplicate_intelligence.possible_duplicate'));
    }

    public function test_report_ai_consent_is_recorded_and_enables_translation_queueing(): void
    {
        config(['ai.enabled' => false, 'duplicate-detection.ai_enabled' => false]);
        Queue::fake([TranslateCommunityReport::class, DetectCommunityReportDuplicates::class]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen']);
        $check = $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => 'A damaged road near the city park',
            'description' => 'A road section near the city park is broken and requires municipal attention.',
        ])->assertOk();
        $data = [
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'municipality_id' => $municipality->id,
            'title' => 'A damaged road near the city park',
            'description' => 'A road section near the city park is broken and requires municipal attention.',
            'report_language' => 'English',
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => (string) Str::uuid(),
            'duplicate_check_token' => $check->json('check_token'),
            'duplicate_warning_acknowledged' => '0',
        ];

        $dataWithoutConsent = $data;
        unset($dataWithoutConsent['ai_processing_consent']);
        $this->actingAs($citizen)->post(route('community.reports.store'), $dataWithoutConsent)
            ->assertRedirect()->assertSessionHasErrors('ai_processing_consent');
        Queue::assertNotPushed(TranslateCommunityReport::class);
        $this->assertDatabaseCount('police_reports', 0);

        $this->actingAs($citizen)->post(route('community.reports.store'), $data)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $report = PoliceReport::query()->where('user_id', $citizen->id)->firstOrFail();
        $this->assertNotNull($report->ai_processing_consent_at);
        $this->assertSame('en', $report->community_original_locale);
        Queue::assertPushed(TranslateCommunityReport::class, fn (TranslateCommunityReport $job): bool => $job->reportId === $report->id);
        Queue::assertPushed(DetectCommunityReportDuplicates::class, fn (DetectCommunityReportDuplicates $job): bool => $job->reportId === $report->id);
    }

    public function test_translation_consent_is_unchecked_and_explained_in_each_supported_language(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $messages = [
            'en' => 'This consent applies only to this report.',
            'sq' => 'Ky pëlqim vlen vetëm për këtë raport.',
            'sr' => 'Ова сагласност важи само за ову пријаву.',
            'bs' => 'Ova saglasnost važi samo za ovu prijavu.',
            'tr' => 'Bu onay yalnızca bu bildirim için geçerlidir.',
        ];

        foreach ($messages as $locale => $message) {
            $this->actingAs($citizen)->get(route('language.switch', ['locale' => $locale, 'return' => 'community.reports.create']))
                ->assertRedirect(route('community.reports.create'));
            $response = $this->get(route('community.reports.create'))
                ->assertOk()
                ->assertSee($message)
                ->assertSee(__('community_report.form.report_language_help'))
                ->assertSee('required');
            preg_match('/<input[^>]*name="ai_processing_consent"[^>]*>/', $response->getContent(), $checkbox);
            $this->assertNotEmpty($checkbox);
            $this->assertStringNotContainsString('checked', $checkbox[0]);
        }
    }

    public function test_english_report_submission_runs_through_sqlite_worker_and_displays_all_translations(): void
    {
        config([
            'ai.enabled' => true,
            'ai.translation.enabled' => true,
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'isolated-test-key',
            'ai.authorization.signing_key' => hash('sha256', 'fictional-report-e2e-key'),
            'ai.gateway.enabled_operations' => ['language_translation'],
            'ai.models.operations.language_translation' => 'gpt-6-luna',
            'ai.translation.detection_confidence' => 0.55,
            'ai.features.language_intelligence.max_retries' => 0,
            'duplicate-detection.ai_enabled' => false,
            'queue.default' => 'database',
            'queue.connections.database.connection' => null,
            'queue.connections.database.queue' => 'default',
        ]);
        $this->mock(AiQuotaLimiter::class, function ($mock): void {
            $mock->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('isolated-translation-reservation');
            $mock->shouldReceive('commit')->zeroOrMoreTimes();
            $mock->shouldReceive('release')->zeroOrMoreTimes();
        });
        $citizen = User::factory()->create(['role' => 'citizen', 'preferred_locale' => 'en']);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $title = 'Fictional road obstruction!';
        $description = 'A road is blocked near the public park.';
        $check = $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => $title,
            'description' => $description,
        ])->assertOk();
        $responses = Http::sequence()->push([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => '{"locale":"en-US","confidence":0.6}']]]],
        ]);
        $translatedText = [
            'sq' => ['Pengesa në rrugë', 'Rruga është e bllokuar pranë parkut publik.'],
            'sr' => ['Препрека на путу', 'Пут је блокиран у близини јавног парка.'],
            'bs' => ['Prepreka na cesti', 'Cesta je blokirana u blizini javnog parka.'],
            'tr' => ['Yol engeli', 'Yol halka açık parkın yakınında kapalı.'],
            'rom-x-kos' => ['Drom si phandlo!', 'O drom si phandlo paÅ¡e o publiko parko.'],
        ];
        foreach ($translatedText as [$titleTranslation, $descriptionTranslation]) {
            foreach ([$titleTranslation, $descriptionTranslation] as $translation) {
                $responses->push([
                    'status' => 'completed',
                    'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode(['translation' => $translation], JSON_UNESCAPED_UNICODE)]]]],
                ]);
            }
        }
        Http::fake(['https://api.openai.com/v1/responses' => $responses]);
        $submissionKey = (string) Str::uuid();
        $this->post(route('community.reports.store'), [
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'municipality_id' => $municipality->id,
            'title' => $title,
            'description' => $description,
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => $submissionKey,
            'duplicate_check_token' => $check->json('check_token'),
            'duplicate_warning_acknowledged' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $report = PoliceReport::query()->where('submission_key', $submissionKey)->firstOrFail();
        for ($attempt = 0; $attempt < 8 && DB::table('jobs')->count() > 0; $attempt++) {
            Artisan::call('queue:work', [
                'connection' => 'database', '--once' => true, '--queue' => 'default', '--sleep' => 0, '--tries' => 1,
            ]);
        }

        $report->refresh();
        $this->assertSame('en', $report->community_original_locale);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('content_translations', 10);
        foreach ($translatedText as $locale => [$titleTranslation, $descriptionTranslation]) {
            $citizen->forceFill(['preferred_locale' => $locale])->save();
            app()->setLocale($locale);
            $this->actingAs($citizen)->get(route('community.reports.show', $report))
                ->assertOk()
                ->assertSee($titleTranslation)
                ->assertSee($descriptionTranslation)
                ->assertDontSee(__('community_ui.unknown_language', [], $locale));
        }
        Http::assertSentCount(11);
    }

    #[DataProvider('communityReportSourceLanguages')]
    public function test_report_submission_detects_all_source_languages_and_displays_each_saved_target_translation(
        string $sourceLocale,
        string $detectedLocale,
        string $title,
        string $description,
        string $additionalContext,
        string $detailObservation,
    ): void {
        config([
            'ai.enabled' => true,
            'ai.translation.enabled' => true,
            'ai.openai.api_key' => 'isolated-translation-test-key',
            'ai.authorization.signing_key' => hash('sha256', 'five-language-e2e-key'),
            'ai.gateway.enabled_operations' => ['language_translation'],
            'ai.models.operations.language_translation' => 'gpt-6-luna',
            'ai.translation.detection_confidence' => 0.55,
            'ai.features.language_intelligence.max_retries' => 0,
            'duplicate-detection.ai_enabled' => false,
            'queue.default' => 'database',
            'queue.connections.database.connection' => null,
            'queue.connections.database.queue' => 'default',
        ]);
        $this->mock(AiQuotaLimiter::class, function ($mock): void {
            $mock->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('isolated-language-direction-reservation');
            $mock->shouldReceive('commit')->zeroOrMoreTimes();
            $mock->shouldReceive('release')->zeroOrMoreTimes();
        });
        Http::preventStrayRequests();
        $responses = Http::sequence()->push([
            'status' => 'completed',
            'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                'locale' => $detectedLocale,
                'confidence' => 0.99,
            ], JSON_THROW_ON_ERROR)]]]],
        ]);
        foreach (SupportedLocale::CODES as $targetLocale) {
            if ($targetLocale === $sourceLocale) {
                continue;
            }
            foreach ($this->communityTranslationFixture($targetLocale) as $translation) {
                $responses->push([
                    'status' => 'completed',
                    'output' => [['type' => 'message', 'content' => [['type' => 'output_text', 'text' => json_encode([
                        'translation' => $translation,
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]]]],
                ]);
            }
        }
        Http::fake(['https://api.openai.com/v1/responses' => $responses]);

        $citizen = User::factory()->create(['role' => 'citizen', 'preferred_locale' => $sourceLocale]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $check = $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => $title,
            'description' => $description,
        ])->assertOk();
        $submissionKey = (string) Str::uuid();
        $this->post(route('community.reports.store'), [
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'municipality_id' => $municipality->id,
            'title' => $title,
            'description' => $description,
            'additional_context' => $additionalContext,
            'category_details' => ['detail_observations' => $detailObservation],
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => $submissionKey,
            'duplicate_check_token' => $check->json('check_token'),
            'duplicate_warning_acknowledged' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $report = PoliceReport::query()->where('submission_key', $submissionKey)->firstOrFail();
        for ($attempt = 0; $attempt < 8 && DB::table('jobs')->count() > 0; $attempt++) {
            Artisan::call('queue:work', [
                'connection' => 'database', '--once' => true, '--queue' => 'default', '--sleep' => 0, '--tries' => 1,
            ]);
        }

        $report->refresh();
        $this->assertTrue($report->ai_processing_consent_at !== null);
        $this->assertSame($sourceLocale, $report->community_original_locale);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('content_translations', 20);
        foreach (SupportedLocale::CODES as $displayLocale) {
            $citizen->forceFill(['preferred_locale' => $displayLocale])->save();
            app()->setLocale($displayLocale);
            $response = $this->actingAs($citizen->fresh())->get(route('community.reports.show', $report))->assertOk();
            $this->assertSame($displayLocale, app()->getLocale());
            if ($displayLocale === $sourceLocale) {
                $response->assertSee($title)->assertSee($description)->assertSee($additionalContext)->assertSee($detailObservation);
            } else {
                [$translatedTitle, $translatedDescription, $translatedContext, $translatedDetail] = $this->communityTranslationFixture($displayLocale);
                $response->assertSee($translatedTitle)->assertSee($translatedDescription)
                    ->assertSee($translatedContext)->assertSee($translatedDetail);
            }
        }
        foreach (SupportedLocale::CODES as $targetLocale) {
            if ($targetLocale === $sourceLocale) {
                continue;
            }
            foreach ([
                'title' => $title,
                'description' => $description,
                'additional_context' => $additionalContext,
                'detail_detail_observations' => $detailObservation,
            ] as $field => $sourceText) {
                $this->assertDatabaseHas('content_translations', [
                    'content_type' => 'community_report',
                    'content_id' => $report->id,
                    'field' => $field,
                    'source_locale' => $sourceLocale,
                    'target_locale' => $targetLocale,
                    'source_hash' => hash('sha256', $sourceText),
                    'status' => 'needs_review',
                ]);
            }
        }
        Http::assertSentCount(21);
    }

    /** @return array<string, array{string, string, string, string, string, string}> */
    public static function communityReportSourceLanguages(): array
    {
        return [
            'Albanian source alias' => ['sq', 'sqi', 'Rruga 12 është e bllokuar!', 'Rruga është e bllokuar pranë parkut publik; mungon shenja R-26-17.', 'Banorët e përdorin rrugën pas orës 18:00.', 'Kalimi pranë shkollës është i pasigurt.'],
            'Serbian source alias' => ['sr', 'srp', 'Пут 12 је блокиран!', 'Пут је блокиран код јавног парка; недостаје ознака R-26-17.', 'Станари користе пут после 18:00.', 'Пролаз поред школе није безбедан.'],
            'English regional alias' => ['en', 'en-US', 'Road 12 is blocked!', 'Road 12 is blocked near the public park; sign R-26-17 is missing.', 'Residents use the road after 18:00.', 'The crossing by the school is unsafe.'],
            'Kosovo Romani source alias' => ['rom-x-kos', 'romani', 'Drom 12 si phandlo!', 'Drom 12 si phandlo paše o publiko parko; naj o signi R-26-17.', 'O manuša labaren o drom palal 18:00.', 'O prekhadipe paše i škola naj siguro.'],
            'Bosnian source alias' => ['bs', 'bos', 'Cesta 12 je blokirana!', 'Cesta je blokirana blizu javnog parka; nedostaje znak R-26-17.', 'Stanovnici koriste cestu nakon 18:00.', 'Prelaz kod škole nije siguran.'],
            'Turkish regional alias' => ['tr', 'tr-TR', '12 numaralı yol kapalı!', '12 numaralı yol halka açık parkın yakınında kapalı; R-26-17 işareti eksik.', 'Sakinler yolu saat 18:00’den sonra kullanıyor.', 'Okulun yanındaki geçit güvenli değil.'],
        ];
    }

    /** @return array{string, string, string, string} */
    private function communityTranslationFixture(string $locale): array
    {
        return match ($locale) {
            'sq' => ['Pengesa në rrugën 12', 'Rruga 12 është e bllokuar pranë parkut publik; mungon shenja R-26-17.', 'Banorët e përdorin rrugën pas orës 18:00.', 'Kalimi pranë shkollës është i pasigurt.'],
            'sr' => ['Препрека на путу 12', 'Пут 12 је блокиран у близини јавног парка; недостаје ознака R-26-17.', 'Станари користе пут после 18:00.', 'Пролаз поред школе није безбедан.'],
            'bs' => ['Prepreka na cesti 12', 'Cesta 12 je blokirana u blizini javnog parka; nedostaje znak R-26-17.', 'Stanovnici koriste cestu nakon 18:00.', 'Prelaz kod škole nije siguran.'],
            'tr' => ['12 numaralı yoldaki engel', '12 numaralı yol halka açık parkın yakınında kapalı; R-26-17 işareti eksik.', 'Sakinler yolu saat 18:00’den sonra kullanıyor.', 'Okulun yanındaki geçit güvenli değil.'],
            'rom-x-kos' => ['Drom 12 si phandlo!', 'Drom 12 si phandlo paše o publiko parko; naj o signi R-26-17.', 'O manuša labaren o drom palal 18:00.', 'O prekhadipe paše i škola naj siguro.'],
            default => ['Road obstruction 12', 'Road 12 is blocked near the public park; sign R-26-17 is missing.', 'Residents use the road after 18:00.', 'The crossing by the school is unsafe.'],
        };
    }

    #[DataProvider('realProviderSourceReports')]
    public function test_opt_in_real_provider_submission_translates_and_displays_every_direction(
        string $sourceLocale,
        string $title,
        string $description,
    ): void {
        if (getenv('AI_TRANSLATION_REAL_PROVIDER_TEST') !== '1') {
            self::markTestSkipped('Set AI_TRANSLATION_REAL_PROVIDER_TEST=1 to authorize real OpenAI requests.');
        }

        $apiKey = (string) config('ai.openai.api_key');
        $redisHost = getenv('AI_QUOTA_TEST_REDIS_HOST');
        $redisPort = getenv('AI_QUOTA_TEST_REDIS_PORT');
        $redisDatabase = getenv('AI_QUOTA_TEST_REDIS_DB');
        if ($apiKey === '' || ! is_string($redisHost) || $redisHost === ''
            || ! is_string($redisPort) || ! ctype_digit($redisPort)
            || ! is_string($redisDatabase) || ! ctype_digit($redisDatabase)) {
            self::markTestSkipped('A configured OpenAI key and separate disposable Redis endpoint are required.');
        }

        config([
            'ai.enabled' => true,
            'ai.translation.enabled' => true,
            'ai.provider' => 'openai',
            'ai.authorization.signing_key' => hash('sha256', 'real-provider-five-language-e2e-key'),
            'ai.gateway.enabled_operations' => ['language_translation'],
            'ai.models.operations.language_translation' => 'gpt-6-luna',
            'ai.translation.detection_confidence' => 0.55,
            'ai.features.language_intelligence.max_retries' => 0,
            'ai.features.language_intelligence.requests_per_minute' => 100,
            'ai.features.language_intelligence.daily_requests' => 500,
            'ai.limits.requests_per_minute' => 100,
            'ai.limits.daily_requests' => 500,
            'ai.quota_ledger_generation' => (string) Str::uuid(),
            'ai.quota_ledger_provisioned' => false,
            'ai.quota_rollback_risk_accepted' => false,
            'duplicate-detection.ai_enabled' => false,
            'queue.default' => 'database',
            'queue.connections.database.connection' => null,
            'queue.connections.database.queue' => 'default',
            'cache.default' => 'redis',
            'cache.prefix' => 'real-translation-test-'.Str::uuid().'-',
            'cache.stores.redis.connection' => 'ai_translation_real_test',
            'database.redis.ai_translation_real_test' => [
                'url' => null,
                'host' => $redisHost,
                'username' => getenv('AI_QUOTA_TEST_REDIS_USERNAME') ?: null,
                'password' => getenv('AI_QUOTA_TEST_REDIS_PASSWORD') ?: null,
                'port' => (int) $redisPort,
                'database' => (int) $redisDatabase,
                'max_retries' => 0,
            ],
        ]);
        app()->forgetInstance('redis');
        app()->forgetInstance('redis.connection');
        app('cache')->purge('redis');
        $this->artisan('ai:quota-ledger:provision')->assertExitCode(0);
        config(['ai.quota_ledger_provisioned' => true, 'ai.quota_rollback_risk_accepted' => true]);
        Http::preventStrayRequests();
        Http::allowStrayRequests(['https://api.openai.com/*']);
        Http::record();

        $citizen = User::factory()->create(['role' => 'citizen', 'preferred_locale' => $sourceLocale]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $check = $this->actingAs($citizen)->postJson(route('community.duplicate-suggestions'), [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => $title,
            'description' => $description,
        ])->assertOk();
        $submissionKey = (string) Str::uuid();
        $this->post(route('community.reports.store'), [
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'municipality_id' => $municipality->id,
            'title' => $title,
            'description' => $description,
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => $submissionKey,
            'duplicate_check_token' => $check->json('check_token'),
            'duplicate_warning_acknowledged' => '0',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $report = PoliceReport::query()->where('submission_key', $submissionKey)->firstOrFail();
        for ($attempt = 0; $attempt < 8 && DB::table('jobs')->count() > 0; $attempt++) {
            Artisan::call('queue:work', [
                'connection' => 'database', '--once' => true, '--queue' => 'default', '--sleep' => 0, '--tries' => 1,
            ]);
        }

        $report->refresh();
        $this->assertSame($sourceLocale, $report->community_original_locale);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('content_translations', 8);
        foreach (SupportedLocale::CODES as $targetLocale) {
            if ($targetLocale === $sourceLocale) {
                continue;
            }
            $fieldTranslations = ContentTranslation::query()
                ->where('content_type', 'community_report')
                ->where('content_id', $report->id)
                ->where('target_locale', $targetLocale)
                ->get()
                ->keyBy('field');
            $this->assertSame(['description', 'title'], $fieldTranslations->keys()->sort()->values()->all());
            $this->assertSame('needs_review', $fieldTranslations['title']->status);
            $this->assertSame('needs_review', $fieldTranslations['description']->status);

            $citizen->forceFill(['preferred_locale' => $targetLocale])->save();
            $response = $this->actingAs($citizen->fresh())->get(route('community.reports.show', $report))->assertOk();
            $response->assertSee($fieldTranslations['title']->generated_translation)
                ->assertSee($fieldTranslations['description']->generated_translation);
        }
        Http::assertSentCount(9);
    }

    /** @return array<string, array{string, string, string}> */
    public static function realProviderSourceReports(): array
    {
        return [
            'Albanian' => ['sq', 'Rruga 12 është e bllokuar!', 'Rruga është e bllokuar pranë parkut publik; mungon shenja R-26-17.'],
            'Serbian' => ['sr', 'Пут 12 је блокиран!', 'Пут је блокиран код јавног парка; недостаје ознака R-26-17.'],
            'English' => ['en', 'Road 12 is blocked!', 'Road 12 is blocked near the public park; sign R-26-17 is missing.'],
            'Bosnian' => ['bs', 'Cesta 12 je blokirana!', 'Cesta je blokirana blizu javnog parka; nedostaje znak R-26-17.'],
            'Turkish' => ['tr', '12 numaralı yol kapalı!', '12 numaralı yol halka açık parkın yakınında kapalı; R-26-17 işareti eksik.'],
        ];
    }

    public function test_citizen_warning_is_saved_and_visible_while_private_updates_remain_hidden(): void
    {
        config(['ai.enabled' => false, 'duplicate-detection.ai_enabled' => false]);
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen']);
        $existing = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Damaged public road near the market');
        $existing->forceFill([
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Reviewed public road concern',
            'public_description' => 'A reviewed public description of damaged road sections near the central market.',
            'public_location_description' => 'Near the central market',
        ])->save();

        $this->actingAs($citizen)->get(route('community.reports.create'))->assertOk();
        $submissionKey = (string) Str::uuid();
        $input = [
            'use_ai' => false,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'title' => 'Reviewed public road concern',
            'description' => 'A reviewed public description of damaged road sections near the central market.',
            'ai_processing_consent' => '1',
        ];
        $check = $this->postJson(route('community.duplicate-suggestions'), $input)->assertOk()
            ->assertJsonFragment(['title' => 'Reviewed public road concern']);
        $this->get(route('community.public-report', $existing))->assertOk()->assertSee('Reviewed public road concern');

        $newReportData = $input + [
            'community_subcategory' => 'damaged_roads',
            'confirm_accuracy' => '1',
            'submission_key' => $submissionKey,
            'duplicate_check_token' => $check->json('check_token'),
            'duplicate_warning_acknowledged' => '1',
        ];
        $this->post(route('community.reports.store'), $newReportData)->assertRedirect();
        $newReport = PoliceReport::query()->where('submission_key', $submissionKey)->firstOrFail();
        $match = CommunityDuplicateMatch::query()->where('warning_report_id', $newReport->id)->firstOrFail();

        $this->assertSame($newReport->id, $match->warning_report_id);
        $this->assertNotNull($match->citizen_warned_at);
        $this->assertNotNull($match->citizen_proceeded_at);
        $this->get(route('community.reports.index'))->assertOk()->assertSee(__('duplicate_intelligence.possible_duplicate'));
        $newReport->updates()->create([
            'description' => 'Secret internal investigation note',
            'staff_user_id' => $citizen->id,
            'is_internal' => true,
            'action' => 'note',
        ]);
        $this->get(route('community.reports.show', $newReport))->assertOk()
            ->assertSee(__('duplicate_intelligence.possible_duplicate'))
            ->assertSee('Reviewed public road concern')
            ->assertDontSee('Secret internal investigation note');
    }

    public function test_municipal_review_actions_are_tenant_scoped_and_audited(): void
    {
        Storage::fake('local');
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $otherMunicipality = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen']);
        $first = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Road repair request one');
        $second = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Road repair request two');
        $first->update(['description' => 'Current report description for a broken road.']);
        $second->update(['description' => 'Possible matching report description near the market.']);
        $attachmentPath = 'community-reports/'.$second->reference.'/comparison.jpg';
        UploadedFile::fake()->image('comparison.jpg', 100, 80)->storeAs(dirname($attachmentPath), basename($attachmentPath), 'local');
        $attachment = $second->attachments()->create([
            'disk' => 'local', 'path' => $attachmentPath, 'original_name' => 'comparison.jpg',
            'mime_type' => 'image/jpeg', 'size' => Storage::disk('local')->size($attachmentPath),
        ]);
        $match = $this->match($first, $second, $municipality);
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $otherStaff = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $otherMunicipality->id]);

        $this->actingAs($staff)->get(route('community.reports.show', $first))->assertOk()
            ->assertSee(__('duplicate_intelligence.review_heading'))
            ->assertSee(__('duplicate_intelligence.current_report'))
            ->assertSee(__('duplicate_intelligence.possible_matching_report'))
            ->assertSee($first->title)
            ->assertSee($first->description)
            ->assertSee($second->title)
            ->assertSee($second->description)
            ->assertSee($municipality->name_en)
            ->assertSee(route('community.reports.attachments.preview', [$second, $attachment]), false)
            ->assertSee('value="needs_review"', false)
            ->assertSee(__('duplicate_intelligence.not_probability'))
            ->assertSee('data-duplicate-review-form', false)
            ->assertSee(__('duplicate_intelligence.review_confirmation'));
        $this->get(route('community.staff.reports.index', ['duplicate_status' => 'possible']))
            ->assertOk()->assertSee($first->title);
        $this->actingAs($otherStaff)->patch(route('community.staff.reports.duplicates.review', [$first, $match]), [
            'decision' => 'not_duplicate',
        ])->assertForbidden();
        $this->actingAs($staff)->followingRedirects()->from(route('community.reports.show', $first))
            ->patch(route('community.staff.reports.duplicates.review', [$first, $match]), [
                'decision' => 'confirmed',
            ])
            ->assertOk()
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('field-group-title-error', false);
        $this->actingAs($staff)->patch(route('community.staff.reports.duplicates.review', [$first, $match]), [
            'decision' => 'confirmed', 'group_title' => 'Central road repairs',
        ])->assertRedirect();
        $this->assertNotNull($match->fresh()->group_id);
        $this->assertSame(1, CommunityIssueGroup::query()->count());
        $this->assertDatabaseHas('community_duplicate_audits', ['match_id' => $match->id, 'event_type' => 'match_confirmed', 'actor_id' => $staff->id]);
        $this->get(route('community.reports.show', $first))->assertOk()->assertSee('Central road repairs');

        $secondMatch = $this->match($first, $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Another road repair request'), $municipality);
        $this->patch(route('community.staff.reports.duplicates.review', [$first, $secondMatch]), ['decision' => 'not_duplicate'])
            ->assertRedirect();
        $this->assertDatabaseHas('community_duplicate_audits', ['match_id' => $secondMatch->id, 'event_type' => 'match_not_duplicate']);

        $furtherReviewMatch = $this->match($first, $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Another possible issue'), $municipality);
        $this->patch(route('community.staff.reports.duplicates.review', [$first, $furtherReviewMatch]), ['decision' => 'needs_review'])
            ->assertRedirect();
        $this->assertSame('needs_review', $furtherReviewMatch->fresh()->review_status);
        $this->assertDatabaseHas('community_duplicate_audits', ['match_id' => $furtherReviewMatch->id, 'event_type' => 'match_needs_review']);

        $first->forceFill(['status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS])->save();
        $addressedMatch = $this->match($first, $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Already resolved road issue'), $municipality);
        $this->patch(route('community.staff.reports.duplicates.review', [$first, $addressedMatch]), [
            'decision' => 'already_addressed', 'reason' => 'Repair already completed',
        ])->assertRedirect();
        $this->assertSame(PoliceReport::COMMUNITY_STATUS_RESOLVED, $first->fresh()->status);
        $this->assertSame('already_addressed', $addressedMatch->fresh()->review_status);
        $this->assertDatabaseHas('community_duplicate_audits', ['match_id' => $addressedMatch->id, 'event_type' => 'match_already_addressed']);
        $this->assertDatabaseHas('police_report_updates', ['police_report_id' => $first->id, 'new_status' => PoliceReport::COMMUNITY_STATUS_RESOLVED, 'is_internal' => false]);

        $separateCitizen = User::factory()->create(['role' => 'citizen']);
        $separateReport = $this->report($separateCitizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Separate road report');
        $otherReport = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Nearby separate road report');
        $notDuplicateMatch = $this->match($separateReport, $otherReport, $municipality);
        $this->actingAs($staff)->patch(route('community.staff.reports.duplicates.review', [$separateReport, $notDuplicateMatch]), [
            'decision' => 'not_duplicate',
        ])->assertRedirect();
        $this->actingAs($separateCitizen)->get(route('community.reports.show', $separateReport))
            ->assertOk()->assertDontSee(__('duplicate_intelligence.possible_duplicate'));

        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $this->actingAs($superAdmin)->patch(route('community.staff.reports.duplicates.review', [$first, $addressedMatch]), [
            'decision' => 'not_duplicate',
        ])->assertForbidden();
    }

    public function test_confirming_a_resolved_duplicate_reverses_its_existing_resolution_award(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $report = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Resolved issue later confirmed duplicate');
        $report->update(['status' => PoliceReport::COMMUNITY_STATUS_RESOLVED]);
        $candidate = $this->report($citizen, $municipality, $category, PoliceReport::REPORT_TYPE_COMMUNITY, 'Previously recorded issue');
        $match = $this->match($report, $candidate, $municipality);
        $match->update(['review_status' => 'not_duplicate']);
        $rewards = app(CivicRewardsService::class);

        $rewards->reconcileCommunityReport($report);

        $this->assertSame(25, $rewards->balance($citizen));
        $this->actingAs($staff)
            ->patch(route('community.staff.reports.duplicates.review', [$report, $match]), [
                'decision' => 'confirmed',
                'group_title' => 'Verified related road issue',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'source_type' => PoliceReport::class,
            'source_id' => $report->id,
            'contribution_type' => 'community_issue_resolved',
            'points' => 15,
        ]);
        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'source_type' => PoliceReport::class,
            'source_id' => $report->id,
            'contribution_type' => 'contribution_reversal',
            'points' => -15,
        ]);
        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'source_type' => PoliceReport::class,
            'source_id' => $report->id,
            'contribution_type' => 'contribution_reversal',
            'points' => -10,
        ]);
        $this->assertSame(0, $rewards->balance($citizen));
    }

    public function test_insights_sections_use_localized_simple_names(): void
    {
        foreach (['en' => 'Insights', 'sq' => 'Vështrime', 'sr' => 'Uvidi'] as $locale => $label) {
            app()->setLocale($locale);
            $this->assertSame($label, __('analytics.nav'));
            $this->assertSame($label, __('analytics.national_nav'));
            $this->assertSame($label, __('analytics.title'));
            $this->assertSame($label, __('analytics.national_title'));
            $this->assertSame($label, __('analytics.ai_title'));
        }

        app()->setLocale('en');
    }

    private function match(PoliceReport $first, PoliceReport $second, Municipality $municipality): CommunityDuplicateMatch
    {
        return CommunityDuplicateMatch::query()->create([
            'municipality_id' => $municipality->id,
            'report_id' => min($first->id, $second->id),
            'candidate_report_id' => max($first->id, $second->id),
            'overall_score' => 0.75,
            'similarity_level' => 'high',
            'review_status' => 'pending',
            'warning_report_id' => $first->id,
            'citizen_warned_at' => now(),
            'citizen_proceeded_at' => now(),
        ]);
    }

    private function report(User $citizen, Municipality $municipality, CommunityCategory $category, string $type, string $title, bool $aiProcessingConsent = false): PoliceReport
    {
        return PoliceReport::query()->create([
            'reference' => strtoupper($type).'-'.fake()->unique()->bothify('????????????'),
            'report_type' => $type,
            'user_id' => $citizen->id,
            'category' => $category->slug,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'title' => $title,
            'description' => 'A long description of a damaged public road that needs municipal attention.',
            'status' => $type === PoliceReport::REPORT_TYPE_COMMUNITY ? PoliceReport::COMMUNITY_STATUS_SUBMITTED : PoliceReport::STATUS_SUBMITTED,
            'is_anonymous' => false,
            'ai_processing_consent_at' => $aiProcessingConsent ? now() : null,
        ]);
    }

    private function enableDuplicateGateway(): void
    {
        config([
            'ai.enabled' => true,
            'ai.provider' => 'openai',
            'ai.openai.api_key' => 'isolated-duplicate-test-key',
            'ai.authorization.signing_key' => hash('sha256', 'duplicate-test-signing-key'),
            'ai.gateway.enabled_operations' => ['community_duplicate_detection'],
            'ai.models.operations.community_duplicate_detection' => 'gpt-6-luna',
            'duplicate-detection.ai_enabled' => true,
        ]);
        Http::preventStrayRequests();
        $this->mock(AiQuotaLimiter::class, function ($mock): void {
            $mock->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('isolated-duplicate-reservation');
            $mock->shouldReceive('commit')->zeroOrMoreTimes();
            $mock->shouldReceive('release')->zeroOrMoreTimes();
        });
    }
}
