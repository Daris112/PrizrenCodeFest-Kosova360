<?php

namespace Tests\Feature\Services\AI\Gateway;

use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\PoliceReportUpdate;
use App\Models\User;
use App\Services\AI\Gateway\AiAuthorizationService;
use App\Services\AI\Gateway\AiAuthorizedPayload;
use App\Services\AI\Gateway\AiQuotaLimiter;
use Closure;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Jobs\FakeJob;
use Mockery;
use Tests\TestCase;

abstract class AiGatewayTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'test-application-key-that-must-not-be-used',
            'ai.authorization.signing_key' => hash('sha256', 'isolated AI gateway test signing key'),
            'ai.enabled' => true,
            'ai.openai.api_key' => 'isolated-test-api-key',
            'ai.gateway.enabled_operations' => ['reporting_insights'],
            'ai.models.global_fallback' => 'gpt-6.2-sol',
            'ai.models.operations.reporting_insights' => 'gpt-6.2-sol',
        ]);

        $quotaLimiter = Mockery::mock(AiQuotaLimiter::class);
        $quotaLimiter->shouldReceive('consume')->zeroOrMoreTimes()->andReturn('test-reservation-id');
        $quotaLimiter->shouldReceive('commit')->zeroOrMoreTimes();
        $quotaLimiter->shouldReceive('release')->zeroOrMoreTimes();
        $this->app->instance(AiQuotaLimiter::class, $quotaLimiter);
    }

    protected function newReport(string $type = PoliceReport::REPORT_TYPE_COMMUNITY, bool $consented = true, array $attributes = []): PoliceReport
    {
        return PoliceReport::query()->create(array_merge([
            'reference' => fake()->unique()->bothify('RPT-########'),
            'report_type' => $type,
            'category' => 'other',
            'title' => 'Streetlight is out',
            'description' => 'A streetlight near the public park has stopped working.',
            'status' => $type === PoliceReport::REPORT_TYPE_COMMUNITY ? PoliceReport::COMMUNITY_STATUS_SUBMITTED : PoliceReport::STATUS_SUBMITTED,
            'community_original_locale' => 'en',
            'ai_processing_consent_at' => $consented ? now()->subMinute() : null,
        ], $attributes));
    }

    protected function newSuperAdmin(array $attributes = []): User
    {
        $actor = User::factory()->create();
        $actor->forceFill(array_merge([
            'role' => 'super_admin',
            'is_active' => true,
        ], $attributes))->save();

        return $actor->refresh();
    }

    protected function newMunicipality(array $attributes = []): Municipality
    {
        return Municipality::query()->create(array_merge([
            'code' => fake()->unique()->bothify('MUN-####'),
            'name_sq' => 'Test municipality',
            'name_sr' => 'Test municipality',
            'name_en' => 'Test municipality',
            'is_active' => true,
        ], $attributes));
    }

    protected function insightsPayload(?int $municipalityId = null): AiAuthorizedPayload
    {
        $actor = $this->newSuperAdmin();
        $this->actingAs($actor);
        $municipalityId ??= $this->newMunicipality()->id;
        for ($index = 0; $index < 5; $index++) {
            $this->newReport(attributes: ['municipality_id' => $municipalityId]);
        }

        return app(AiAuthorizationService::class)->forReportingInsights(today()->toDateString(), today()->toDateString(), $municipalityId);
    }

    protected function responseFor(PoliceReport $report, bool $isInternal = false): PoliceReportUpdate
    {
        return PoliceReportUpdate::query()->create([
            'police_report_id' => $report->id,
            'description' => 'The community maintenance team has been notified.',
            'is_internal' => $isInternal,
        ]);
    }

    protected function withQueuedAiJob(string $jobClass, Closure $callback): mixed
    {
        $jobId = (string) fake()->uuid();
        $job = Mockery::mock(FakeJob::class)->makePartial();
        $job->shouldReceive('resolveQueuedJobClass')->zeroOrMoreTimes()->andReturn($jobClass);
        $job->shouldReceive('getJobId')->zeroOrMoreTimes()->andReturn($jobId);
        $processing = new JobProcessing('database', $job);
        try {
            event($processing);

            return $callback();
        } finally {
            event(new JobProcessed('database', $job));
        }
    }
}
