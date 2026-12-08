<?php

namespace Tests\Feature;

use App\Models\CommunityCategory;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Models\User;
use App\Services\AI\Gateway\AiFailureCategory;
use App\Services\AI\Gateway\AiProviderException;
use App\Services\AI\Gateway\AiQuotaLimiter;
use App\Services\Analytics\ReportingAnalyticsService;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Mockery;
use Tests\TestCase;

class ReportingIntelligenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
        Cache::flush();
        config([
            'ai.enabled' => true,
            'ai.authorization.signing_key' => hash('sha256', 'isolated reporting insights signing key'),
            'ai.gateway.enabled_operations' => ['civic_assistant_chat', 'reporting_insights'],
            'ai.models.global_fallback' => 'gpt-6.2-sol',
            'ai.models.operations.reporting_insights' => 'gpt-6.2-sol',
        ]);
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('isolated-reporting-reservation');
        $quotaLimiter->shouldReceive('commit')->zeroOrMoreTimes();
        $quotaLimiter->shouldReceive('release')->zeroOrMoreTimes();
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
    }

    public function test_municipal_intelligence_is_scoped_and_uses_aggregate_metrics(): void
    {
        $prizren = $this->municipality('prizren');
        $prishtina = $this->municipality('prishtin%');
        $administrator = $this->user('municipal_admin', $prizren);
        $local = $this->report($prizren, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now()->subDays(2));
        $outside = $this->report($prishtina, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_RESOLVED, now()->subDays(2));
        $this->report($prizren, PoliceReport::REPORT_TYPE_POLICE, PoliceReport::STATUS_SUBMITTED, now()->subDays(2));

        $this->actingAs($administrator)->get(route('reporting-intelligence.municipality', ['from' => today()->subDays(7)->toDateString(), 'to' => today()->toDateString()]))
            ->assertOk()->assertSee('Prizren')->assertSee('Community reports')->assertDontSee('Police reports')
            ->assertSee('1')->assertDontSee($outside->reference)->assertDontSee($local->description);
    }

    public function test_police_admin_sees_only_assigned_municipal_police_aggregates(): void
    {
        $prizren = $this->municipality('prizren');
        $prishtina = $this->municipality('prishtin%');
        $policeAdmin = $this->user('police_admin', $prizren);
        $this->report($prizren, PoliceReport::REPORT_TYPE_POLICE, PoliceReport::STATUS_UNDER_REVIEW, now());
        $this->report($prishtina, PoliceReport::REPORT_TYPE_POLICE, PoliceReport::STATUS_CLOSED, now());
        $this->report($prizren, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());

        $this->actingAs($policeAdmin)->get(route('reporting-intelligence.municipality'))
            ->assertOk()->assertSee('Police reports')->assertDontSee('Community reports')->assertSee('Prizren');
    }

    public function test_super_admin_gets_national_aggregates_without_individual_report_data(): void
    {
        $superAdmin = $this->user('super_admin');
        $report = $this->report($this->municipality('prizren'), PoliceReport::REPORT_TYPE_POLICE, PoliceReport::STATUS_SUBMITTED, now());

        $this->actingAs($superAdmin)->get(route('reporting-intelligence.national'))
            ->assertOk()->assertSee(__('analytics.national_title'))->assertSee(__('analytics.municipalities_title'))
            ->assertSee('Prizren')->assertDontSee($report->reference)->assertDontSee($report->description);
        $this->get(route('reporting-intelligence.national.municipality', ['municipality' => $report->municipality_id]))
            ->assertOk()->assertSee('Prizren')->assertDontSee($report->reference)->assertDontSee($report->description);
        $this->assertSame(38, Municipality::query()->count());
    }

    public function test_category_aggregates_group_by_the_selected_category_expression(): void
    {
        $municipality = $this->municipality('prizren');
        $category = CommunityCategory::query()->create([
            'slug' => 'analytics-roads',
            'name_sq' => 'Rrugët',
            'name_sr' => 'Putevi',
            'name_en' => 'Roads',
        ]);
        $report = $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        $report->forceFill(['community_category_id' => $category->id, 'community_subcategory' => 'Potholes'])->saveQuietly();
        $categoryQuerySql = null;

        DB::listen(function (QueryExecuted $query) use (&$categoryQuerySql): void {
            if (str_contains($query->sql, 'community_categories')) {
                $categoryQuerySql = $query->sql;
            }
        });

        $metrics = app(ReportingAnalyticsService::class)->municipality(
            $municipality,
            today()->toDateString(),
            today()->toDateString(),
            'community',
        );

        $this->assertSame([['category' => 'Roads', 'total' => 1]], $metrics['categories']);
        $this->assertIsString($categoryQuerySql);
        $this->assertStringContainsString(
            'group by COALESCE(community_categories.name_en, police_reports.community_subcategory, police_reports.category)',
            $categoryQuerySql,
        );
    }

    public function test_unauthorized_roles_and_export_scope_are_enforced(): void
    {
        $prizren = $this->municipality('prizren');
        $citizen = $this->user('citizen', $prizren);
        $municipalAdmin = $this->user('municipal_admin', $prizren);

        $this->actingAs($citizen)->get(route('reporting-intelligence.municipality'))->assertForbidden();
        $this->actingAs($municipalAdmin)->get(route('reporting-intelligence.national'))->assertForbidden();
        $this->actingAs($citizen)->postJson(route('reporting-intelligence.insights'), ['from' => today()->toDateString(), 'to' => today()->toDateString()])->assertForbidden();
        $this->actingAs($municipalAdmin)->get(route('reporting-intelligence.export', ['municipality_id' => $this->municipality('prishtin%')->id]))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_invalid_periods_are_rejected_and_ai_unavailability_is_graceful(): void
    {
        $admin = $this->user('municipal_admin', $this->municipality('prizren'));
        config(['ai.enabled' => true, 'ai.openai.api_key' => '']);

        $this->actingAs($admin)->get(route('reporting-intelligence.municipality', ['from' => today()->toDateString(), 'to' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors('to');
        $this->postJson(route('reporting-intelligence.insights'), ['from' => today()->toDateString(), 'to' => today()->toDateString()])
            ->assertStatus(503)->assertJsonPath('message', __('analytics.ai_error'));
    }

    public function test_resolution_time_uses_the_first_recorded_terminal_transition(): void
    {
        $municipality = $this->municipality('prizren');
        $report = $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_RESOLVED, now()->subHours(4));
        PoliceReportUpdate::query()->where('police_report_id', $report->id)->delete();
        $report->updates()->create(['new_status' => PoliceReport::COMMUNITY_STATUS_RESOLVED, 'description' => 'Resolved by the municipal team.', 'created_at' => now()]);

        $metrics = app(ReportingAnalyticsService::class)->municipality($municipality, today()->toDateString(), today()->toDateString(), 'community');

        $this->assertSame(4.0, $metrics['average_resolution_hours']);
        $this->assertSame(100.0, $metrics['resolution_rate']);
    }

    public function test_insights_use_gateway_and_send_only_bounded_aggregate_metrics(): void
    {
        Http::preventStrayRequests();
        config(['ai.openai.api_key' => 'isolated-test-key']);
        Http::fake(['api.openai.com/v1/responses' => $this->successfulOpenAiResponse('Five reports were recorded.')]);
        $municipality = $this->municipality('prizren');
        $admin = $this->user('municipal_admin', $municipality);
        for ($index = 0; $index < 5; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }
        $policeReport = $this->report($municipality, PoliceReport::REPORT_TYPE_POLICE, PoliceReport::STATUS_SUBMITTED, now());

        $this->actingAs($admin)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ])->assertOk()->assertJsonPath('insight', 'Five reports were recorded.');

        Http::assertSent(static function (Request $request) use ($policeReport): bool {
            $data = $request->data();
            $body = $data['input'][0]['content'] ?? '';

            return ($data['model'] ?? null) === 'gpt-6.2-sol'
                && str_contains($body, 'period_total')
                && ! str_contains($body, $policeReport->reference)
                && ! str_contains($body, 'Private report description')
                && ! str_contains($body, 'Sensitive private report title')
                && ! str_contains($body, $policeReport->municipality);
        });
        Http::assertSentCount(1);
    }

    public function test_insight_authorization_preserves_turkish_locale_and_output_instruction(): void
    {
        Http::preventStrayRequests();
        config(['ai.openai.api_key' => 'isolated-test-key']);
        Http::fake(['api.openai.com/v1/responses' => $this->successfulOpenAiResponse('Beş bildirim alındı.')]);
        $municipality = $this->municipality('prizren');
        $admin = $this->user('municipal_admin', $municipality);
        $admin->forceFill(['preferred_locale' => 'tr'])->save();
        for ($index = 0; $index < 5; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }

        $this->actingAs($admin)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(),
            'to' => today()->toDateString(),
        ])->assertOk()->assertJsonPath('insight', 'Beş bildirim alındı.');

        Http::assertSent(fn (Request $request): bool => str_contains(json_encode($request->data()), 'Turkish')
            && str_contains(json_encode($request->data()), 'Turkish letters'));
    }

    public function test_insights_reject_unauthorized_and_inactive_users(): void
    {
        $municipality = $this->municipality('prizren');
        $citizen = $this->user('citizen', $municipality);
        $this->actingAs($citizen)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ])->assertForbidden();

        $inactiveAdmin = $this->user('super_admin');
        $inactiveAdmin->forceFill(['is_active' => false])->save();
        $this->actingAs($inactiveAdmin)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ])->assertRedirect();
    }

    public function test_non_super_admin_cannot_select_another_municipality_for_insights(): void
    {
        $administrator = $this->user('municipal_admin', $this->municipality('prizren'));
        $otherMunicipality = $this->municipality('prishtin%');

        $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(), 'municipality_id' => $otherMunicipality->id,
        ])->assertForbidden();
    }

    public function test_insights_minimum_threshold_returns_empty_state_without_provider_request(): void
    {
        Http::preventStrayRequests();
        config(['ai.openai.api_key' => 'isolated-test-key']);
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('municipal_admin', $municipality);
        for ($index = 0; $index < 4; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }

        $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ])->assertOk()->assertJsonPath('insight', __('analytics.insight_unavailable'));

        Http::assertNothingSent();
    }

    public function test_insights_reject_frontend_model_overrides(): void
    {
        Http::preventStrayRequests();
        $administrator = $this->user('municipal_admin', $this->municipality('prizren'));

        $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(), 'model' => 'attacker-selected-model',
        ])->assertUnprocessable()->assertJsonValidationErrors('model');

        Http::assertNothingSent();
    }

    public function test_insights_fail_safely_without_a_supported_model_configuration(): void
    {
        Http::preventStrayRequests();
        config([
            'ai.openai.api_key' => 'isolated-test-key',
            'ai.models.operations.reporting_insights' => 'unsupported-model',
            'ai.models.global_fallback' => null,
        ]);
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('municipal_admin', $municipality);
        for ($index = 0; $index < 5; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }

        $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ])->assertServiceUnavailable()->assertJsonPath('message', __('analytics.ai_error'));

        Http::assertNothingSent();
    }

    public function test_gateway_quota_rejection_prevents_provider_request(): void
    {
        Http::preventStrayRequests();
        config(['ai.openai.api_key' => 'isolated-test-key']);
        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->once()->andThrow(new AiProviderException(AiFailureCategory::RateLimited));
        $quotaLimiter->shouldNotReceive('commit');
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('municipal_admin', $municipality);
        for ($index = 0; $index < 5; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }

        $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ])->assertTooManyRequests()->assertJsonPath('message', __('analytics.ai_error'));

        Http::assertNothingSent();
    }

    public function test_successful_insight_is_cached_to_prevent_duplicate_paid_submissions(): void
    {
        Http::preventStrayRequests();
        config(['ai.openai.api_key' => 'isolated-test-key']);
        Http::fake(['api.openai.com/v1/responses' => $this->successfulOpenAiResponse('Five reports were recorded.')]);
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('municipal_admin', $municipality);
        for ($index = 0; $index < 5; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }
        $body = ['from' => today()->toDateString(), 'to' => today()->toDateString()];

        $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), $body)->assertOk();
        $this->postJson(route('reporting-intelligence.insights'), $body)->assertOk();

        Http::assertSentCount(1);
    }

    public function test_insights_provider_authentication_failure_is_safe(): void
    {
        $this->assertProviderFailureResponse(Http::response(['error' => ['code' => 'invalid_api_key']], 401), 503);
    }

    public function test_insights_provider_rate_limit_is_returned_safely(): void
    {
        $this->assertProviderFailureResponse(Http::response(['error' => ['code' => 'rate_limit_exceeded']], 429), 429);
    }

    public function test_insights_invalid_provider_output_is_returned_safely(): void
    {
        $this->assertProviderFailureResponse(Http::response(['status' => 'completed', 'output' => []]), 503);
    }

    public function test_insights_provider_timeout_is_returned_safely(): void
    {
        Http::preventStrayRequests();
        Http::fake(static function (): never {
            throw new ConnectionException('private timeout diagnostic');
        });
        config(['ai.openai.api_key' => 'isolated-test-key', 'ai.gateway.max_retries' => 0]);
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('municipal_admin', $municipality);
        for ($index = 0; $index < 5; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }

        $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ])->assertServiceUnavailable()->assertJsonPath('message', __('analytics.ai_error'));
    }

    private function assertProviderFailureResponse(mixed $providerResponse, int $expectedStatus): void
    {
        Http::preventStrayRequests();
        Http::fake(['api.openai.com/v1/responses' => $providerResponse]);
        config(['ai.openai.api_key' => 'isolated-test-key', 'ai.gateway.max_retries' => 0]);
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('municipal_admin', $municipality);
        for ($index = 0; $index < 5; $index++) {
            $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        }

        $response = $this->actingAs($administrator)->postJson(route('reporting-intelligence.insights'), [
            'from' => today()->toDateString(), 'to' => today()->toDateString(),
        ]);

        self::assertSame($expectedStatus, $response->getStatusCode(), $response->getContent());
        self::assertSame(__('analytics.ai_error'), $response->json('message'));
        self::assertStringNotContainsString('isolated-test-key', $response->getContent());
    }

    public function test_new_reports_invalidate_cached_municipality_analytics(): void
    {
        $municipality = $this->municipality('prizren');
        $service = app(ReportingAnalyticsService::class);
        $before = $service->municipality($municipality, today()->toDateString(), today()->toDateString(), 'community');
        $this->assertSame(0, $before['total']);

        $this->report($municipality, PoliceReport::REPORT_TYPE_COMMUNITY, PoliceReport::COMMUNITY_STATUS_SUBMITTED, now());
        $after = $service->municipality($municipality, today()->toDateString(), today()->toDateString(), 'community');

        $this->assertSame(1, $after['total']);
    }

    public function test_municipality_analytics_uses_the_selected_interface_language(): void
    {
        $municipality = $this->municipality('prizren');
        $administrator = $this->user('municipal_admin', $municipality);
        $this->actingAs($administrator);

        foreach (['sq', 'sr', 'en', 'bs', 'tr', 'rom-x-kos'] as $locale) {
            $administrator->forceFill(['preferred_locale' => $locale])->save();
            $response = $this->get(route('reporting-intelligence.municipality'))->assertOk();

            $response->assertSee(__('analytics.dashboard_subtitle', [], $locale))
                ->assertSee(__('analytics.observed_title', [], $locale))
                ->assertSee(__('analytics.ai_interpretation_title', [], $locale))
                ->assertSee(__('analytics.ai_disclaimer', [], $locale))
                ->assertSee(__('analytics.clear_period', [], $locale));
            if ($locale !== 'en') {
                $response->assertDontSee('Only authorized aggregate reporting data is shown.');
            }
        }
    }

    private function municipality(string $code): Municipality
    {
        return Municipality::query()->where('code', 'like', $code)->firstOrFail();
    }

    private function user(string $role, ?Municipality $municipality = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true, 'municipality_id' => $municipality?->id])->save();

        return $user;
    }

    private function report(Municipality $municipality, string $type, string $status, Carbon $createdAt): PoliceReport
    {
        $report = PoliceReport::create([
            'reference' => 'PC-'.strtoupper($type).'-'.str()->random(12), 'report_type' => $type,
            'category' => 'other', 'title' => 'Sensitive private report title', 'description' => 'Private report description must not be rendered in aggregate analytics.',
            'municipality_id' => $municipality->id, 'municipality' => $municipality->name_en, 'status' => $status,
        ]);
        $report->forceFill(['created_at' => $createdAt, 'updated_at' => $createdAt])->saveQuietly();

        return $report;
    }

    /** @return array<string, mixed> */
    private function successfulOpenAiResponse(string $summary): array
    {
        return [
            'status' => 'completed',
            'output' => [[
                'type' => 'message',
                'content' => [['type' => 'output_text', 'text' => json_encode(['summary' => $summary], JSON_THROW_ON_ERROR)]],
            ]],
        ];
    }
}
