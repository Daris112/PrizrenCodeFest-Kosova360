<?php

namespace Tests\Feature;

use App\Models\CivicReward;
use App\Models\CivicRewardRedemption;
use App\Models\CivicRewardTransaction;
use App\Models\CommunityCampaign;
use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Models\VolunteerRegistration;
use App\Services\CivicRewardsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class CivicRewardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_civic_rewards_page_shows_all_sections_in_supported_locales(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        foreach (['bs', 'tr'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->actingAs($citizen)
                ->get(route('civic-rewards.impact'))
                ->assertOk()
                ->assertSee('Kosova360 Civic Rewards')
                ->assertSee('How to Earn Points')
                ->assertSee('+10')
                ->assertSee('+15')
                ->assertSee('+30')
                ->assertSee('+40')
                ->assertSee('+25')
                ->assertSee('+50')
                ->assertSee('0–99')
                ->assertSee('100–299')
                ->assertSee('300–599')
                ->assertSee('600+')
                ->assertSee('available-rewards-title')
                ->assertSee('achievements-title')
                ->assertSee('activity-title')
                ->assertSee('redemptions-title')
                ->assertDontSee('pc-dash-sidebar');
        }
    }

    public function test_community_report_lifecycle_awards_acceptance_and_resolution_points_once(): void
    {
        $municipality = Municipality::query()->create(['code' => 'LIFECYCLE-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $report = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional road issue', 'description' => 'A fictional road issue for lifecycle verification.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
        ]);

        $this->actingAs($staff)->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
            'description' => 'The municipality accepted this issue for action.',
        ])->assertRedirect();
        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id, 'contribution_type' => 'community_report_verified', 'points' => 10,
            'idempotency_reference' => 'community_report_verified:'.PoliceReport::class.':'.$report->id,
        ]);
        $this->assertSame(10, app(CivicRewardsService::class)->balance($citizen->fresh()));

        $this->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'description' => 'Work has started on this issue.',
        ])->assertRedirect();
        $this->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_RESOLVED,
            'description' => 'The municipal repair has been completed successfully.',
            'resolution_details' => 'The fictional repair was completed.',
        ])->assertRedirect();
        $this->assertSame(25, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->actingAs($citizen)->get(route('civic-rewards.impact'))->assertOk()->assertSee('25')->assertSee('Kosova360 Civic Rewards');

        $this->actingAs($staff)->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_CLOSED,
            'description' => 'The resolved issue is now closed.',
        ])->assertRedirect();
        $this->assertSame(25, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->assertDatabaseCount('civic_reward_transactions', 2);
    }

    public function test_rejected_and_pending_duplicate_report_lifecycles_do_not_award_points(): void
    {
        $municipality = Municipality::query()->create(['code' => 'INELIGIBLE-REPORT-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $makeReport = fn (string $title): PoliceReport => PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => $title, 'description' => 'Fictional report used for lifecycle verification.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
        ]);
        $rejected = $makeReport('Fictional rejected report');
        $duplicate = $makeReport('Fictional duplicate report');
        $candidate = $makeReport('Fictional duplicate candidate');
        DB::table('community_duplicate_matches')->insert([
            'municipality_id' => $municipality->id,
            'report_id' => $duplicate->id,
            'candidate_report_id' => $candidate->id,
            'review_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($staff)->patch(route('community.staff.reports.status', $rejected), [
            'status' => PoliceReport::COMMUNITY_STATUS_REJECTED,
            'description' => 'This fictional report was rejected after review.',
        ])->assertRedirect();
        $this->patch(route('community.staff.reports.status', $duplicate), [
            'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
            'description' => 'This report is awaiting duplicate review.',
        ])->assertRedirect();

        $this->assertSame(0, app(CivicRewardsService::class)->balance($citizen));
        $this->assertDatabaseCount('civic_reward_transactions', 0);
    }

    public function test_confirmed_duplicate_report_does_not_receive_resolution_points(): void
    {
        $municipality = Municipality::query()->create(['code' => 'CONFIRMED-DUPLICATE-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $candidateCitizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $report = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional confirmed duplicate', 'description' => 'A fictional confirmed duplicate.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
        ]);
        $candidate = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $candidateCitizen->id,
            'category' => 'other', 'title' => 'Fictional original issue', 'description' => 'A fictional original issue.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
        ]);
        DB::table('community_duplicate_matches')->insert([
            'municipality_id' => $municipality->id,
            'report_id' => $report->id,
            'candidate_report_id' => $candidate->id,
            'review_status' => 'confirmed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($staff)->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_RESOLVED,
            'description' => 'The confirmed duplicate issue was resolved.',
            'resolution_details' => 'The related issue was handled.',
        ])->assertRedirect();

        $this->assertSame(0, app(CivicRewardsService::class)->balance($citizen));
        $this->assertDatabaseMissing('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'contribution_type' => 'community_issue_resolved',
        ]);
        $this->assertDatabaseCount('civic_reward_transactions', 0);
    }

    public function test_already_addressed_resolution_awards_only_the_missing_resolution_points(): void
    {
        $municipality = Municipality::query()->create(['code' => 'ADDRESSED-REWARD-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $candidateCitizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $report = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional addressed issue', 'description' => 'A fictional issue used for lifecycle verification.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
        ]);
        $candidate = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $candidateCitizen->id,
            'category' => 'other', 'title' => 'Fictional related issue', 'description' => 'A fictional related issue.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
        ]);

        $this->actingAs($staff)->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
            'description' => 'Accepted for municipal action.',
        ])->assertRedirect();
        $this->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'description' => 'Work is in progress.',
        ])->assertRedirect();
        $this->patch(route('community.staff.reports.status', $candidate), [
            'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
            'description' => 'Accepted for municipal review.',
        ])->assertRedirect();

        $matchId = DB::table('community_duplicate_matches')->insertGetId([
            'municipality_id' => $municipality->id,
            'report_id' => $report->id,
            'candidate_report_id' => $candidate->id,
            'review_status' => 'pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->patch(route('community.staff.reports.duplicates.review', [$report, $matchId]), [
            'decision' => 'already_addressed',
            'reason' => 'The issue was resolved through municipal work.',
        ])->assertRedirect();

        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'contribution_type' => 'community_issue_resolved',
            'points' => 15,
            'idempotency_reference' => 'community_issue_resolved:'.PoliceReport::class.':'.$report->id,
        ]);
        $this->assertSame(25, app(CivicRewardsService::class)->balance($citizen->fresh()));
        app(CivicRewardsService::class)->reconcileCommunityReport($report->fresh(), $staff);
        $this->assertDatabaseCount('civic_reward_transactions', 3);
        $this->actingAs($citizen)->get(route('civic-rewards.impact'))
            ->assertOk()
            ->assertSee('25')
            ->assertSee('Resolved community issue')
            ->assertSee('+15')
            ->assertSee('Kosova360 Civic Rewards');
    }

    public function test_resolution_ledger_and_balance_roll_back_with_the_report_transition(): void
    {
        Notification::fake();
        Queue::fake();
        $municipality = Municipality::query()->create(['code' => 'ROLLBACK-REWARD-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $report = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional rollback issue', 'description' => 'A fictional issue for rollback verification.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
        ]);
        app(CivicRewardsService::class)->award($citizen, 'community_report_verified', PoliceReport::class, $report->id, 'Community report verified by municipal review.');

        DB::beginTransaction();
        $this->actingAs($staff)->patch(route('community.staff.reports.status', $report), [
            'status' => PoliceReport::COMMUNITY_STATUS_RESOLVED,
            'description' => 'The fictional issue has been resolved.',
            'resolution_details' => 'The fictional resolution was completed.',
        ])->assertRedirect();

        $this->assertSame(25, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'contribution_type' => 'community_issue_resolved',
            'points' => 15,
        ]);
        DB::rollBack();

        $this->assertSame(PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, $report->fresh()->status);
        $this->assertSame(10, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->assertDatabaseMissing('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'contribution_type' => 'community_issue_resolved',
        ]);
    }

    public function test_explicit_recovery_command_is_dry_run_by_default_and_idempotent_when_applied(): void
    {
        $municipality = Municipality::query()->create(['code' => 'RECOVERY-REWARD-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $report = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional recovery issue', 'description' => 'A fictional issue for repair-command verification.',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_RESOLVED,
        ]);

        $this->artisan('civic-rewards:repair-resolved-report', ['reference' => $report->reference])
            ->expectsOutput('Eligible report; the 15-point resolution ledger entry is missing. Re-run with --apply to repair this report only.')
            ->assertExitCode(0);
        $this->assertSame(0, app(CivicRewardsService::class)->balance($citizen));
        $this->assertDatabaseCount('civic_reward_transactions', 0);

        $this->artisan('civic-rewards:repair-resolved-report', ['reference' => $report->reference, '--apply' => true])->assertExitCode(0);
        $this->assertSame(15, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->assertDatabaseCount('civic_reward_transactions', 1);

        $this->artisan('civic-rewards:repair-resolved-report', ['reference' => $report->reference, '--apply' => true])->assertExitCode(0);
        $this->assertSame(15, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->assertDatabaseCount('civic_reward_transactions', 1);
    }

    public function test_completed_community_project_awards_its_proposer_through_project_review_lifecycle(): void
    {
        $municipality = Municipality::query()->create(['code' => 'PROJECT-REWARD-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $admin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $project = CommunityProjectProposal::query()->create([
            'proposer_user_id' => $citizen->id, 'municipality_id' => $municipality->id,
            'title' => 'Fictional clean-up project', 'slug' => 'fictional-clean-up-project',
            'description' => 'A fictional project used to verify the completion lifecycle.', 'category' => 'environment',
            'goals' => 'Complete a fictional community clean-up.', 'expected_benefits' => 'A cleaner fictional local park.',
            'estimated_timeline' => 'One month', 'status' => 'approved',
        ]);

        $this->actingAs($admin)->patch(route('projects.review', $project), ['status' => 'completed'])->assertRedirect();

        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id, 'contribution_type' => 'community_project_completed', 'points' => 40,
            'idempotency_reference' => 'community_project_completed:'.CommunityProjectProposal::class.':'.$project->id,
        ]);
        $this->assertSame(40, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->assertDatabaseCount('civic_reward_transactions', 1);
    }

    public function test_campaign_approval_awards_existing_verified_environmental_attendance(): void
    {
        $municipality = Municipality::query()->create(['code' => 'CAMPAIGN-REWARD-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $organizer = User::factory()->create(['role' => 'volunteer_organizer']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $admin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $campaign = CommunityCampaign::query()->create([
            'organizer_user_id' => $organizer->id, 'municipality_id' => $municipality->id,
            'title' => 'Fictional park campaign', 'slug' => 'fictional-park-campaign', 'description' => 'A fictional campaign.',
            'starts_on' => today()->subDay(), 'ends_on' => today()->addDay(), 'status' => 'pending_review',
        ]);
        $activity = VolunteerActivity::query()->create([
            'organizer_user_id' => $organizer->id, 'municipality_id' => $municipality->id,
            'title' => 'Fictional tree planting', 'slug' => 'fictional-tree-planting', 'description' => 'A fictional approved environmental event.',
            'category' => 'environment', 'location' => 'Fictional park', 'starts_at' => now(), 'ends_at' => now()->addHours(2),
            'duration_minutes' => 120, 'safety_information' => 'Follow the safe instructions.', 'status' => 'completed', 'approved_at' => now(),
        ]);
        $campaign->activities()->attach($activity);
        $registration = VolunteerRegistration::query()->create([
            'volunteer_activity_id' => $activity->id, 'user_id' => $citizen->id, 'status' => 'registered', 'registered_at' => now(),
        ]);
        $attendance = $registration->attendance()->create(['attended' => true, 'is_verified' => true, 'verified_minutes' => 90]);

        $this->actingAs($admin)->patch(route('volunteering.campaigns.approve', $campaign))->assertRedirect();

        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id, 'contribution_type' => 'environmental_campaign_participation', 'points' => 25,
            'source_id' => $attendance->id,
        ]);
        $this->assertSame(25, app(CivicRewardsService::class)->balance($citizen->fresh()));
        $this->assertDatabaseCount('civic_reward_transactions', 1);
    }

    public function test_award_is_idempotent_and_impact_page_is_limited_to_the_signed_in_citizen(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $anotherCitizen = User::factory()->create(['role' => 'citizen']);
        $service = app(CivicRewardsService::class);
        $service->award($citizen, 'volunteer_activity_attended', 'activity_attendance', 41, 'Organizer verified attendance.');
        $service->award($citizen, 'volunteer_activity_attended', 'activity_attendance', 41, 'Organizer verified attendance.');

        $this->assertSame(30, $service->balance($citizen));
        $this->assertDatabaseCount('civic_reward_transactions', 1);
        $this->actingAs($citizen)->get(route('civic-rewards.impact'))->assertOk()->assertSee('30');
        $this->actingAs($anotherCitizen)->get(route('civic-rewards.impact'))->assertOk()->assertDontSee('Organizer verified attendance.');
    }

    public function test_missing_point_rule_is_logged_without_logging_contribution_content(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) use ($citizen): bool {
                $this->assertSame('Civic reward award skipped because its point rule is missing, inactive, or zero.', $message);
                $this->assertSame($citizen->id, $context['user_id']);
                $this->assertFalse($context['rule_exists']);
                $this->assertArrayNotHasKey('reason', $context);

                return true;
            });

        $transaction = app(CivicRewardsService::class)->award(
            $citizen,
            'unconfigured_contribution',
            'community-report',
            71,
            'Private report detail must not enter application logs.',
        );

        $this->assertNull($transaction);
        $this->assertSame(0, app(CivicRewardsService::class)->balance($citizen));
    }

    public function test_my_account_displays_real_civic_impact_and_progress_boundaries(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $this->actingAs($citizen)->get(route('activity.index'))
            ->assertOk()
            ->assertSee('My Civic Impact')
            ->assertSee('Community Starter')
            ->assertSee('Open Civic Impact')
            ->assertSee('Start with a verified community report');

        foreach ([
            [50, 'Community Starter', 50, 50],
            [250, 'Active Citizen', 75, 50],
            [450, 'Community Champion', 50, 150],
            [600, 'Kosovo Impact Leader', 100, 0],
        ] as [$points, $expectedLevel, $expectedProgress, $expectedRemaining]) {
            $user = User::factory()->create(['role' => 'citizen']);
            CivicRewardTransaction::query()->create([
                'user_id' => $user->id,
                'points' => $points,
                'contribution_type' => 'admin_adjustment',
                'reason' => 'Fictional progress boundary.',
                'idempotency_reference' => 'boundary:'.$points.':'.$user->id,
                'created_at' => now(),
            ]);

            $summary = app(CivicRewardsService::class)->impactSummary($user);
            $this->assertSame($expectedLevel, $summary['level']->name);
            $this->assertSame($expectedProgress, $summary['progress']);
            $this->assertSame($expectedRemaining, $summary['pointsToNext']);
            $this->assertLessThanOrEqual(100, $summary['progress']);
        }

        $leader = User::factory()->create(['role' => 'citizen']);
        CivicRewardTransaction::query()->create([
            'user_id' => $leader->id,
            'points' => 600,
            'contribution_type' => 'admin_adjustment',
            'reason' => 'Fictional maximum-level boundary.',
            'idempotency_reference' => 'maximum:'.$leader->id,
            'created_at' => now(),
        ]);
        $this->actingAs($leader)->get(route('activity.index'))
            ->assertOk()
            ->assertSee('Kosovo Impact Leader')
            ->assertSee('Maximum achievement status reached')
            ->assertSee('600');
    }

    public function test_partner_dependent_catalogue_entries_are_visible_but_cannot_be_redeemed(): void
    {
        $municipality = Municipality::query()->create(['code' => 'PARTNER-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $partnerReward = CivicReward::query()->where('name', 'Educational Voucher')->firstOrFail();

        $this->actingAs($citizen)->get(route('civic-rewards.impact'))
            ->assertOk()
            ->assertSee('Educational Voucher')
            ->assertSee('Awaiting partner confirmation');
        $partnerRewardResponse = $this->actingAs($citizen)->get(route('civic-rewards.impact'));
        $partnerRewardResponse->assertOk();
        $content = $partnerRewardResponse->getContent();
        $rewardTitlePosition = strpos($content, 'Educational Voucher');
        $cardStart = strrpos(substr($content, 0, $rewardTitlePosition), '<article');
        $cardEnd = strpos($content, '</article>', $rewardTitlePosition);
        $partnerCard = substr($content, $cardStart, $cardEnd - $cardStart);
        $this->assertStringNotContainsString('text-emerald-700', $partnerCard);
        $this->assertStringContainsString('text-amber-800">Awaiting partner</p>', $partnerCard);
        $this->assertStringContainsString('Awaiting partner confirmation. This reward cannot currently be requested.', $partnerCard);
        $this->assertStringNotContainsString('Request reward', $partnerCard);
        $this->post(route('civic-rewards.redeem', $partnerReward), ['request_key' => (string) Str::uuid()])->assertNotFound();

        $this->assertDatabaseCount('civic_reward_redemptions', 0);
    }

    public function test_reward_creation_name_uniqueness_respects_catalogue_scope(): void
    {
        $firstMunicipality = Municipality::query()->create(['code' => 'UNIQUE-REWARD-A', 'name_sq' => 'A', 'name_sr' => 'A', 'name_en' => 'A']);
        $secondMunicipality = Municipality::query()->create(['code' => 'UNIQUE-REWARD-B', 'name_sq' => 'B', 'name_sr' => 'B', 'name_en' => 'B']);
        $globalReward = CivicReward::query()->create(['name' => 'Shared name', 'description' => 'Existing global.', 'points_required' => 10, 'is_active' => true]);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $firstAdmin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $firstMunicipality->id]);
        $secondAdmin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $secondMunicipality->id]);
        $payload = [
            'name' => '  SHARED NAME  ',
            'description' => 'A fictional reward entry.',
            'points_required' => 10,
            'icon' => 'sparkles',
            'is_active' => '1',
        ];

        $this->actingAs($superAdmin)->post(route('civic-rewards.admin.catalogue.store'), $payload)
            ->assertSessionHasErrors(['name' => __('validation.unique', ['attribute' => __('civic_rewards.admin.reward_name')])]);
        $this->actingAs($firstAdmin)->post(route('civic-rewards.admin.catalogue.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();
        $this->actingAs($firstAdmin)->post(route('civic-rewards.admin.catalogue.store'), $payload)
            ->assertSessionHasErrors(['name' => __('validation.unique', ['attribute' => __('civic_rewards.admin.reward_name')])]);
        $this->actingAs($secondAdmin)->post(route('civic-rewards.admin.catalogue.store'), $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('civic_rewards', ['id' => $globalReward->id, 'municipality_id' => null]);
        $this->assertDatabaseHas('civic_rewards', ['name' => 'SHARED NAME', 'municipality_id' => $firstMunicipality->id]);
        $this->assertDatabaseHas('civic_rewards', ['name' => 'SHARED NAME', 'municipality_id' => $secondMunicipality->id]);
    }

    public function test_reward_update_rejects_duplicates_but_allows_its_own_name(): void
    {
        $municipality = Municipality::query()->create(['code' => 'UNIQUE-UPDATE', 'name_sq' => 'A', 'name_sr' => 'A', 'name_en' => 'A']);
        $admin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $target = CivicReward::query()->create(['name' => 'Target reward', 'description' => 'Target.', 'points_required' => 10, 'municipality_id' => $municipality->id, 'is_active' => true]);
        CivicReward::query()->create(['name' => 'Existing reward', 'description' => 'Existing.', 'points_required' => 10, 'municipality_id' => $municipality->id, 'is_active' => true]);
        $payload = [
            'name' => ' existing REWARD ',
            'description' => 'Updated description.',
            'points_required' => 10,
            'icon' => 'sparkles',
            'is_active' => '1',
        ];

        $this->actingAs($admin)->patch(route('civic-rewards.admin.catalogue.update', $target), $payload)
            ->assertSessionHasErrors(['name' => __('validation.unique', ['attribute' => __('civic_rewards.admin.reward_name')])]);
        $payload['name'] = '  TARGET REWARD  ';
        $this->actingAs($admin)->patch(route('civic-rewards.admin.catalogue.update', $target), $payload)->assertRedirect();

        $this->assertDatabaseHas('civic_rewards', ['id' => $target->id, 'name' => 'TARGET REWARD']);
    }

    public function test_administrators_can_create_rewards_with_safe_availability_and_active_state(): void
    {
        Storage::fake('local');
        $municipality = Municipality::query()->create(['code' => 'REWARD-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $otherMunicipality = Municipality::query()->create(['code' => 'OTHER-REWARD-CITY', 'name_sq' => 'Other', 'name_sr' => 'Other', 'name_en' => 'Other']);
        $admin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);

        $this->actingAs($admin)->post(route('civic-rewards.admin.catalogue.store'), [
            'name' => 'Fictional local recognition',
            'description' => 'A test only recognition reward.',
            'points_required' => 75,
            'quantity_available' => 5,
            'icon' => 'sparkles',
            'is_active' => '0',
            'municipality_id' => $otherMunicipality->id,
            'image' => UploadedFile::fake()->image('fictional-reward.png'),
        ])->assertRedirect();

        $reward = CivicReward::query()->where('name', 'Fictional local recognition')->firstOrFail();
        $this->assertDatabaseHas('civic_rewards', [
            'name' => 'Fictional local recognition',
            'municipality_id' => $municipality->id,
            'is_active' => false,
            'points_required' => 75,
        ]);
        Storage::disk('local')->assertExists($reward->image_path);
        $this->actingAs($admin)->get(route('civic-rewards.reward.image', $reward))->assertOk();

        $otherReward = CivicReward::query()->create([
            'name' => 'Outside municipality reward',
            'description' => 'Fictional local reward.',
            'points_required' => 10,
            'municipality_id' => $otherMunicipality->id,
            'is_active' => true,
        ]);
        $this->patch(route('civic-rewards.admin.catalogue.update', $otherReward), [
            'name' => 'Changed outside reward',
            'description' => 'Unauthorized change.',
            'points_required' => 10,
            'is_active' => '1',
            'icon' => 'sparkles',
        ])->assertNotFound();
        $this->assertDatabaseHas('civic_rewards', ['id' => $otherReward->id, 'name' => 'Outside municipality reward']);
    }

    public function test_approval_debits_once_and_rejection_never_debits(): void
    {
        $municipality = Municipality::query()->create(['code' => 'REDEEM-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $admin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $service = app(CivicRewardsService::class);
        $service->award($citizen, 'community_report_verified', 'report', 23, 'Verified fictional report.');
        $service->award($citizen, 'community_issue_resolved', 'report', 23, 'Resolved fictional report.');
        $reward = CivicReward::query()->create(['name' => 'Fictional civic certificate', 'description' => 'Test only', 'points_required' => 15, 'quantity_available' => 2, 'is_active' => true]);
        $request = $service->requestRedemption($citizen, $reward, (string) Str::uuid());
        $service->reviewRedemption($request, $admin, 'approved', 'Approved fictional request.');
        try {
            $service->reviewRedemption($request->fresh(), $admin, 'approved', 'Repeated approval attempt.');
            $this->fail('A reviewed redemption should not be processed a second time.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }
        $this->assertSame(10, $service->balance($citizen));
        $this->assertDatabaseCount('civic_reward_transactions', 3);
        $this->actingAs($admin)->patch(route('civic-rewards.admin.redemptions.fulfill', $request))->assertRedirect();
        $this->assertSame('fulfilled', $request->fresh()->status);
        $this->assertSame($admin->id, $request->fresh()->fulfilled_by_user_id);
        $this->patch(route('civic-rewards.admin.redemptions.fulfill', $request))->assertStatus(409);

        $secondReward = CivicReward::query()->create(['name' => 'Second fictional item', 'description' => 'Test only', 'points_required' => 10, 'is_active' => true]);
        $second = $service->requestRedemption($citizen, $secondReward, (string) Str::uuid());
        $service->reviewRedemption($second, $admin, 'rejected', 'Rejected fictional request.');
        $this->assertSame(10, $service->balance($citizen));
        $this->assertSame(CivicRewardRedemption::STATUS_REJECTED, $second->fresh()->status);
    }

    public function test_insufficient_balance_prevents_redemption(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $reward = CivicReward::query()->create(['name' => 'Test reward', 'description' => 'Test only', 'points_required' => 1, 'is_active' => true]);

        try {
            app(CivicRewardsService::class)->requestRedemption($citizen, $reward, (string) Str::uuid());
            $this->fail('Expected insufficient balance validation.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('civic_reward_redemptions', 0);
        }
    }

    public function test_pending_reservation_blocks_spending_and_failed_approval_keeps_redemption_pending(): void
    {
        $municipality = Municipality::query()->create(['code' => 'RESERVE-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $admin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $service = app(CivicRewardsService::class);
        $service->award($citizen, 'community_report_verified', 'fictional-report', 80, 'Fictional verified report.');
        $service->award($citizen, 'community_issue_resolved', 'fictional-report', 80, 'Fictional issue resolved.');
        $reward = CivicReward::query()->create(['name' => 'First fictional reward', 'description' => 'Test only', 'points_required' => 20, 'is_active' => true]);
        $requestKey = (string) Str::uuid();
        $redemption = $service->requestRedemption($citizen, $reward, $requestKey);
        $sameRequest = $service->requestRedemption($citizen, $reward, $requestKey);
        $this->assertSame($redemption->id, $sameRequest->id);

        $anotherReward = CivicReward::query()->create(['name' => 'Second fictional reward', 'description' => 'Test only', 'points_required' => 15, 'is_active' => true]);
        try {
            $service->requestRedemption($citizen, $anotherReward, (string) Str::uuid());
            $this->fail('A pending reservation should reduce available points.');
        } catch (ValidationException) {
            $this->assertDatabaseCount('civic_reward_redemptions', 1);
        }

        CivicRewardTransaction::query()->create([
            'user_id' => $citizen->id, 'points' => -15, 'contribution_type' => 'admin_adjustment',
            'reason' => 'Fictional post-request correction.', 'idempotency_reference' => 'test-adjustment:'.Str::uuid(), 'created_at' => now(),
        ]);
        try {
            $service->reviewRedemption($redemption, $admin, 'approved', 'Should fail balance check.');
            $this->fail('Approval should fail after the balance falls below the reserved cost.');
        } catch (ValidationException) {
            $this->assertSame(CivicRewardRedemption::STATUS_PENDING, $redemption->fresh()->status);
            $this->assertDatabaseMissing('civic_reward_transactions', ['contribution_type' => 'reward_redemption']);
        }
    }

    public function test_community_report_points_wait_for_duplicate_review_and_never_apply_to_police_reports(): void
    {
        $municipality = Municipality::query()->create(['code' => 'TEST-CIVIC', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $report = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional issue', 'description' => 'Fictional description',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
        ]);
        $candidate = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional candidate', 'description' => 'Fictional description',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
        ]);
        $matchId = DB::table('community_duplicate_matches')->insertGetId([
            'municipality_id' => $municipality->id, 'report_id' => $report->id, 'candidate_report_id' => $candidate->id,
            'review_status' => 'pending', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $service = app(CivicRewardsService::class);
        $service->reconcileCommunityReport($report);
        $this->assertSame(0, $service->balance($citizen));
        DB::table('community_duplicate_matches')->where('id', $matchId)->update(['review_status' => 'not_duplicate']);
        $service->reconcileCommunityReport($report);
        $this->assertSame(10, $service->balance($citizen));
        $service->reconcileCommunityReport($report);
        $this->assertSame(10, $service->balance($citizen));

        $report->update(['status' => PoliceReport::COMMUNITY_STATUS_REJECTED]);
        $service->reconcileCommunityReport($report);
        $service->reconcileCommunityReport($report);
        $this->assertSame(0, $service->balance($citizen));
        $this->assertFalse($service->impactSummary($citizen)['achievements'][0]['earned']);
        $this->assertDatabaseCount('civic_reward_transactions', 2);

        $report->update(['status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED]);
        $service->reconcileCommunityReport($report);
        $service->reconcileCommunityReport($report);
        $this->assertSame(10, $service->balance($citizen));
        $this->assertTrue($service->impactSummary($citizen)['achievements'][0]['earned']);
        $this->assertDatabaseCount('civic_reward_transactions', 3);

        $policeReport = PoliceReport::query()->create([
            'reference' => 'PR-'.Str::upper(Str::random(12)), 'report_type' => 'police', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional police report', 'description' => 'Private fictional description',
            'municipality_id' => $municipality->id, 'status' => 'closed',
        ]);
        $service->reconcileCommunityReport($policeReport);
        $this->assertSame(10, $service->balance($citizen));
    }

    public function test_municipal_admin_cannot_review_a_redemption_from_another_municipality(): void
    {
        $firstMunicipality = Municipality::query()->create(['code' => 'TEST-ONE', 'name_sq' => 'One', 'name_sr' => 'One', 'name_en' => 'One']);
        $secondMunicipality = Municipality::query()->create(['code' => 'TEST-TWO', 'name_sq' => 'Two', 'name_sr' => 'Two', 'name_en' => 'Two']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $firstMunicipality->id]);
        $admin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $secondMunicipality->id]);
        $service = app(CivicRewardsService::class);
        $service->award($citizen, 'community_report_verified', 'report', 99, 'Test verified contribution.');
        $reward = CivicReward::query()->create(['name' => 'Scoped reward', 'description' => 'Test only', 'points_required' => 1, 'municipality_id' => $firstMunicipality->id, 'is_active' => true]);
        $redemption = $service->requestRedemption($citizen, $reward, (string) Str::uuid());

        $this->expectException(HttpException::class);
        $service->reviewRedemption($redemption, $admin, 'approved', 'Unauthorized cross-municipality attempt.');
    }

    public function test_closing_a_resolved_community_report_does_not_reverse_resolution_points(): void
    {
        $municipality = Municipality::query()->create(['code' => 'RESOLVED-CITY', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $report = PoliceReport::query()->create([
            'reference' => 'CR-'.Str::upper(Str::random(12)), 'report_type' => 'community', 'user_id' => $citizen->id,
            'category' => 'other', 'title' => 'Fictional resolved issue', 'description' => 'Fictional description',
            'municipality_id' => $municipality->id, 'status' => PoliceReport::COMMUNITY_STATUS_ASSIGNED,
        ]);
        $service = app(CivicRewardsService::class);
        $service->reconcileCommunityReport($report);
        $report->update(['status' => PoliceReport::COMMUNITY_STATUS_RESOLVED]);
        $service->reconcileCommunityReport($report);
        $this->assertSame(25, $service->balance($citizen));
        $report->update(['status' => PoliceReport::COMMUNITY_STATUS_CLOSED]);
        $service->reconcileCommunityReport($report);
        $this->assertSame(25, $service->balance($citizen));
        $this->assertDatabaseCount('civic_reward_transactions', 2);
    }

    public function test_super_admin_sees_aggregates_without_individual_citizen_records(): void
    {
        $municipality = Municipality::query()->create(['code' => 'SUPER-TEST', 'name_sq' => 'Test', 'name_sr' => 'Test', 'name_en' => 'Test']);
        $citizen = User::factory()->create(['role' => 'citizen', 'name' => 'Fictional Private Citizen', 'municipality_id' => $municipality->id]);
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $service = app(CivicRewardsService::class);
        $service->award($citizen, 'community_report_verified', 'fictional-report', 121, 'Fictional verified contribution.');
        $reward = CivicReward::query()->create(['name' => 'Global reward test', 'description' => 'Test only', 'points_required' => 1, 'is_active' => true]);
        $redemption = $service->requestRedemption($citizen, $reward, (string) Str::uuid());

        $this->withSession(['locale' => 'rom-x-kos'])->actingAs($superAdmin)->get(route('civic-rewards.admin.index'))
            ->assertOk()
            ->assertSee('Administracija e Nagradon e Dizutnengo')
            ->assertSee('Globalne agregime rezulutura e nagradengo')
            ->assertSee('Globalne agregime rezulutura e nagradengo')
            ->assertSee('Akceptirime raporti e komunitetesko')
            ->assertDontSee('Fictional Private Citizen')
            ->assertDontSee($citizen->email);
        $this->patch(route('civic-rewards.admin.redemptions.review', $redemption), ['decision' => 'approved', 'reason' => 'Should be denied.'])->assertForbidden();
        $this->post(route('civic-rewards.admin.adjustments.store'), ['user_id' => $citizen->id, 'points' => 1, 'reason' => 'Should be denied.'])->assertForbidden();
    }
}
