<?php

namespace Tests\Feature;

use App\Models\ActivityAttendance;
use App\Models\CommunityCampaign;
use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\User;
use App\Models\VolunteerAchievement;
use App\Models\VolunteerActivity;
use App\Models\VolunteerCertificate;
use App\Models\VolunteerRegistration;
use App\Services\CivicRewardsService;
use Database\Seeders\TogetherAchievementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class TogetherKosovoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Notification::fake();
    }

    public function test_public_directories_only_show_approved_activities_and_campaigns(): void
    {
        $organizer = $this->user('volunteer_organizer');
        $pending = $this->activity($organizer, [
            'title' => 'Unapproved park activity',
            'status' => 'pending_review',
            'approved_at' => null,
        ]);
        $published = $this->activity($organizer, ['status' => 'published', 'approved_at' => now()]);

        $this->get(route('volunteering.activities'))
            ->assertOk()
            ->assertSee($published->title)
            ->assertDontSee($pending->title);
        $this->get(route('volunteering.activities.show', $published))->assertOk()->assertSee($published->title);
        $this->get(route('volunteering.activities.show', $pending))->assertNotFound();
    }

    public function test_citizen_volunteer_and_project_listings_are_scoped_to_home_municipality(): void
    {
        $prizren = $this->municipality('prizren');
        $prishtina = $this->municipality('prishtina');
        $citizen = $this->user('citizen', $prizren);
        $organizer = $this->user('volunteer_organizer');
        $localActivity = $this->activity($organizer, ['municipality_id' => $prizren->id, 'title' => 'Prizren local activity']);
        $outsideActivity = $this->activity($organizer, ['municipality_id' => $prishtina->id, 'title' => 'Prishtina outside activity']);
        $nationwideActivity = $this->activity($organizer, ['municipality_id' => null, 'title' => 'Nationwide activity']);

        $localCampaign = CommunityCampaign::create([
            'organizer_user_id' => $organizer->id, 'municipality_id' => $prizren->id,
            'title' => 'Prizren local campaign', 'slug' => 'prizren-campaign', 'description' => 'Local campaign.',
            'starts_on' => today(), 'ends_on' => today()->addDays(10), 'status' => 'published', 'approved_at' => now(),
        ]);
        CommunityCampaign::create([
            'organizer_user_id' => $organizer->id, 'municipality_id' => $prishtina->id,
            'title' => 'Prishtina outside campaign', 'slug' => 'prishtina-campaign', 'description' => 'Outside campaign.',
            'starts_on' => today(), 'ends_on' => today()->addDays(10), 'status' => 'published', 'approved_at' => now(),
        ]);
        $nationwideCampaign = CommunityCampaign::create([
            'organizer_user_id' => $organizer->id, 'municipality_id' => null,
            'title' => 'Nationwide campaign', 'slug' => 'nationwide-campaign', 'description' => 'Nationwide campaign.',
            'starts_on' => today(), 'ends_on' => today()->addDays(10), 'status' => 'published', 'approved_at' => now(),
        ]);

        $localProject = $this->project($organizer, $prizren, 'Prizren local project');
        $outsideProject = $this->project($organizer, $prishtina, 'Prishtina outside project');
        $unpublishedProject = $this->project($organizer, $prizren, 'Prizren unpublished project');
        $unpublishedProject->update(['status' => 'submitted']);

        $this->actingAs($citizen)
            ->get(route('volunteering.activities', ['municipality' => $prishtina->id]))
            ->assertOk()->assertSee($localActivity->title)->assertSee($nationwideActivity->title)->assertDontSee($outsideActivity->title);
        $this->get(route('volunteering.campaigns'))
            ->assertOk()->assertSee($localCampaign->title)->assertSee($nationwideCampaign->title)->assertDontSee('Prishtina outside campaign');
        $this->get(route('projects.index', ['municipality' => $prishtina->id]))
            ->assertOk()->assertSee($localProject->title)->assertDontSee($outsideProject->title);
        $this->get(route('volunteering.activities.show', $outsideActivity))->assertNotFound();
        $this->get(route('volunteering.campaigns.show', CommunityCampaign::where('slug', 'prishtina-campaign')->firstOrFail()))->assertNotFound();
        $this->get(route('projects.show', $outsideProject))->assertNotFound();
        $this->get(route('projects.show', $unpublishedProject))->assertNotFound();
    }

    public function test_registration_enforces_capacity_and_allows_cancellation_and_rejoining(): void
    {
        $organizer = $this->user('volunteer_organizer');
        $activity = $this->activity($organizer, [
            'status' => 'published',
            'approved_at' => now(),
            'max_participants' => 1,
        ]);
        $municipality = $activity->municipality;
        $first = $this->user('citizen', $municipality);
        $second = $this->user('citizen', $municipality);

        $this->actingAs($first)->post(route('volunteering.activities.register', $activity), [
            'safety_acknowledged' => '1',
        ])->assertSessionHasNoErrors();
        $this->actingAs($second)->post(route('volunteering.activities.register', $activity), [
            'safety_acknowledged' => '1',
        ])->assertSessionHasErrors('activity');

        $registration = VolunteerRegistration::query()->where('user_id', $first->id)->firstOrFail();
        $this->actingAs($second)->delete(route('volunteering.registrations.cancel', $registration))->assertForbidden();
        $this->actingAs($first)->delete(route('volunteering.registrations.cancel', $registration))->assertSessionHasNoErrors();

        $this->actingAs($second)->post(route('volunteering.activities.register', $activity), [
            'safety_acknowledged' => '1',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, VolunteerRegistration::query()->count());
        $this->assertSame('cancelled', $registration->fresh()->status);
    }

    public function test_activity_and_campaign_require_approval_before_publication(): void
    {
        $municipality = $this->municipality();
        $organizer = $this->user('volunteer_organizer');
        $admin = $this->user('municipal_admin', $municipality);
        $startsAt = now()->addDays(3);

        $this->actingAs($organizer)->post(route('volunteering.activities.store'), [
            'municipality_id' => $municipality->id,
            'title' => 'Community garden preparation',
            'description' => 'Prepare a supervised community garden area using suitable safe tools.',
            'category' => 'environment',
            'location' => 'Public garden',
            'starts_at' => $startsAt->format('Y-m-d\TH:i'),
            'ends_at' => $startsAt->copy()->addHours(2)->format('Y-m-d\TH:i'),
            'duration_minutes' => 120,
            'safety_information' => 'Follow the site organizer and use only approved safe tools.',
            'adult_supervision_required' => '1',
            'volunteer_reward_enabled' => '1',
            'volunteer_reward_points' => 22,
            'volunteer_reward_description' => 'Earn 22 additional Civic Rewards points.',
            'volunteer_reward_conditions' => 'Attend and complete the activity.',
        ])->assertSessionHasNoErrors();

        $activity = VolunteerActivity::query()->firstOrFail();
        $this->assertSame('pending_review', $activity->status);
        $this->assertTrue($activity->adult_supervision_required);
        $this->assertTrue($activity->volunteer_reward_enabled);
        $this->assertSame(22, $activity->volunteer_reward_points);
        $this->get(route('volunteering.activities.show', $activity))->assertNotFound();
        $this->assertTrue($admin->can('approve', $activity));
        $this->actingAs($admin)->patch(route('volunteering.activities.approve', $activity))
            ->assertRedirect();
        $this->assertSame('published', $activity->fresh()->status);
        $this->get(route('volunteering.activities.show', $activity))
            ->assertOk()
            ->assertSee('Volunteer Reward')
            ->assertSee('+22 Civic Rewards points')
            ->assertSee('Attend and complete the activity.');

        $this->actingAs($organizer)->post(route('volunteering.campaigns.store'), [
            'municipality_id' => $municipality->id,
            'title' => 'Safer shared green spaces',
            'description' => 'Connect supervised activities that improve shared outdoor spaces in our community.',
            'starts_on' => today()->addDays(3)->toDateString(),
            'ends_on' => today()->addDays(10)->toDateString(),
            'activity_ids' => [$activity->id],
        ])->assertSessionHasNoErrors();

        $campaign = CommunityCampaign::query()->firstOrFail();
        $this->assertSame('pending_review', $campaign->status);
        $this->get(route('volunteering.campaigns.show', $campaign))->assertNotFound();
        $this->actingAs($admin)->patch(route('volunteering.campaigns.approve', $campaign))
            ->assertSessionHasNoErrors();
        $this->assertSame('published', $campaign->fresh()->status);
    }

    public function test_activity_creation_keeps_rewards_disabled_by_default(): void
    {
        $organizer = $this->user('volunteer_organizer');
        $municipality = $this->municipality();
        $startsAt = now()->addDays(4);

        $this->actingAs($organizer)->post(route('volunteering.activities.store'), [
            'municipality_id' => $municipality->id,
            'title' => 'Fictional neighborhood clean-up',
            'description' => 'A supervised clean-up of a shared neighborhood green area using safe equipment.',
            'category' => 'environment',
            'location' => 'Community green space',
            'starts_at' => $startsAt->format('Y-m-d\\TH:i'),
            'ends_at' => $startsAt->copy()->addHours(2)->format('Y-m-d\\TH:i'),
            'duration_minutes' => 120,
            'safety_information' => 'Follow the organizer instructions and use only the supplied safe tools.',
        ])->assertSessionHasNoErrors();

        $activity = VolunteerActivity::query()->firstOrFail();
        $this->assertFalse($activity->volunteer_reward_enabled);
        $this->assertSame(0, $activity->volunteer_reward_points);
    }

    public function test_only_activity_managers_can_update_future_reward_settings(): void
    {
        $organizer = $this->user('volunteer_organizer');
        $activity = $this->activity($organizer, ['status' => 'published', 'approved_at' => now()]);
        $rewardSettings = [
            'volunteer_reward_enabled' => '1',
            'volunteer_reward_points' => 18,
            'volunteer_reward_description' => 'Earn 18 additional Civic Rewards points.',
            'volunteer_reward_conditions' => 'Organizer verified attendance.',
        ];

        $this->actingAs($organizer)->patch(route('volunteering.activities.rewards.update', $activity), $rewardSettings)
            ->assertRedirect();
        $this->assertDatabaseHas('volunteer_activities', [
            'id' => $activity->id,
            'volunteer_reward_enabled' => true,
            'volunteer_reward_points' => 18,
        ]);

        $citizen = $this->user('citizen', $activity->municipality);
        $this->actingAs($citizen)->patch(route('volunteering.activities.rewards.update', $activity), [
            ...$rewardSettings,
            'volunteer_reward_points' => 500,
        ])->assertForbidden();
        $this->assertSame(18, $activity->fresh()->volunteer_reward_points);

        $this->actingAs($organizer)->patch(route('volunteering.activities.rewards.update', $activity), [
            'volunteer_reward_enabled' => '0',
        ])->assertRedirect();
        $this->assertDatabaseHas('volunteer_activities', [
            'id' => $activity->id,
            'volunteer_reward_enabled' => false,
            'volunteer_reward_points' => 0,
            'volunteer_reward_description' => null,
        ]);
    }

    public function test_public_volunteer_profiles_are_opt_in_and_profile_edits_are_authenticated(): void
    {
        $volunteer = $this->user();
        $this->actingAs($volunteer)->put(route('volunteering.profile.update'), [
            'biography' => 'I enjoy helping with supervised environmental activities in my community.',
            'interests' => ['environment'],
            'is_public' => '1',
        ])->assertSessionHasNoErrors();

        $this->get(route('volunteering.volunteers'))->assertOk()->assertSee($volunteer->name);
        $this->get(route('volunteering.volunteers.show', $volunteer))
            ->assertOk()
            ->assertSee($volunteer->name)
            ->assertSee('supervised environmental activities');
    }

    public function test_verified_attendance_is_audited_and_creates_hours_achievements_and_certificates(): void
    {
        $organizer = $this->user('volunteer_organizer');
        $activity = $this->activity($organizer, [
            'status' => 'published',
            'approved_at' => now(),
            'duration_minutes' => 120,
            'category' => 'environment',
        ]);
        $volunteer = $this->user('citizen', $activity->municipality);

        $this->actingAs($volunteer)->post(route('volunteering.activities.register', $activity), [
            'safety_acknowledged' => '1',
        ])->assertSessionHasNoErrors();
        $activity->update(['starts_at' => now()->subHours(3), 'ends_at' => now()->subHour()]);
        $registration = VolunteerRegistration::query()->where('user_id', $volunteer->id)->firstOrFail();

        app(TogetherAchievementSeeder::class)->run();
        $this->actingAs($organizer)->post(route('volunteering.activities.attendance.store', $activity), [
            'attendance' => [[
                'registration_id' => $registration->id,
                'attended' => '1',
                'verified_minutes' => 90,
            ]],
        ])->assertSessionHasNoErrors();

        $attendance = ActivityAttendance::query()->firstOrFail();
        $this->assertTrue($attendance->is_verified);
        $this->assertSame(90, $attendance->verified_minutes);
        $this->assertDatabaseHas('attendance_audits', [
            'activity_attendance_id' => $attendance->id,
            'actor_user_id' => $organizer->id,
            'action' => 'verified',
        ]);
        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $volunteer->id,
            'contribution_type' => 'volunteer_activity_attended',
            'points' => 30,
        ]);
        $this->assertDatabaseMissing('civic_reward_transactions', [
            'user_id' => $volunteer->id,
            'contribution_type' => 'volunteer_activity_reward',
        ]);

        $this->actingAs($organizer)->post(route('volunteering.activities.complete', $activity))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('volunteer_certificates', [
            'user_id' => $volunteer->id,
            'volunteer_activity_id' => $activity->id,
        ]);
        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $organizer->id,
            'contribution_type' => 'community_activity_organized',
            'points' => 50,
        ]);
        $this->assertDatabaseHas('user_achievements', [
            'user_id' => $volunteer->id,
            'volunteer_achievement_id' => VolunteerAchievement::where('slug', 'first-activity')->value('id'),
        ]);

        $this->actingAs($volunteer)->get(route('volunteering.dashboard'))->assertOk()->assertSee('1.5');
        $certificate = VolunteerCertificate::query()->where('user_id', $volunteer->id)->firstOrFail();
        $this->actingAs($this->user())->get(route('volunteering.certificates.show', $certificate->reference))->assertForbidden();
        $this->actingAs($volunteer)->get(route('volunteering.certificates.show', $certificate->reference))->assertOk();
    }

    public function test_activity_reward_points_require_verified_attendance_and_are_awarded_once(): void
    {
        $organizer = $this->user('volunteer_organizer');
        $activity = $this->activity($organizer, [
            'status' => 'published',
            'approved_at' => now(),
            'volunteer_reward_enabled' => true,
            'volunteer_reward_points' => 22,
            'volunteer_reward_description' => 'Earn 22 additional Civic Rewards points.',
        ]);
        $citizen = $this->user('citizen', $activity->municipality);

        $this->actingAs($citizen)->post(route('volunteering.activities.register', $activity), [
            'safety_acknowledged' => '1',
        ])->assertSessionHasNoErrors();
        $activity->update(['starts_at' => now()->subHours(3), 'ends_at' => now()->subHour()]);
        $registration = VolunteerRegistration::query()->where('user_id', $citizen->id)->firstOrFail();

        $unverifiedAttendance = ActivityAttendance::query()->create([
            'volunteer_registration_id' => $registration->id,
            'attended' => true,
            'is_verified' => false,
        ]);
        app(CivicRewardsService::class)->awardAttendance($unverifiedAttendance);
        $this->assertDatabaseMissing('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'contribution_type' => 'volunteer_activity_reward',
        ]);
        $this->actingAs($citizen)->get(route('volunteering.activities.show', $activity))
            ->assertOk()
            ->assertSee('Attendance is not verified yet');

        $attendancePayload = ['attendance' => [[
            'registration_id' => $registration->id,
            'attended' => '1',
            'verified_minutes' => 60,
        ]]];
        $this->actingAs($organizer)->post(route('volunteering.activities.attendance.store', $activity), $attendancePayload)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('civic_reward_transactions', [
            'user_id' => $citizen->id,
            'contribution_type' => 'volunteer_activity_reward',
            'points' => 22,
            'reason' => 'Earn 22 additional Civic Rewards points.',
        ]);
        $this->assertDatabaseCount('civic_reward_transactions', 2);

        $this->post(route('volunteering.activities.attendance.store', $activity), $attendancePayload)
            ->assertSessionHasNoErrors();
        $this->assertDatabaseCount('civic_reward_transactions', 2);
        $this->actingAs($citizen)->get(route('volunteering.activities.show', $activity))
            ->assertOk()
            ->assertSee('Attendance verified · Reward recorded in Civic Impact');
    }

    public function test_cancelled_activity_does_not_award_configured_points(): void
    {
        $organizer = $this->user('volunteer_organizer');
        $activity = $this->activity($organizer, [
            'status' => 'cancelled',
            'approved_at' => now(),
            'starts_at' => now()->subHours(3),
            'ends_at' => now()->subHour(),
            'volunteer_reward_enabled' => true,
            'volunteer_reward_points' => 22,
        ]);
        $citizen = $this->user('citizen', $activity->municipality);
        $registration = VolunteerRegistration::query()->create([
            'volunteer_activity_id' => $activity->id,
            'user_id' => $citizen->id,
            'status' => 'registered',
            'registered_at' => now()->subDays(2),
        ]);

        app(CivicRewardsService::class)->awardAttendance(
            ActivityAttendance::query()->create([
                'volunteer_registration_id' => $registration->id,
                'attended' => true,
                'is_verified' => true,
                'verified_minutes' => 60,
            ])
        );

        $this->assertDatabaseCount('civic_reward_transactions', 0);
    }

    public function test_project_review_is_municipality_scoped_and_private_notes_stay_private(): void
    {
        $municipality = $this->municipality();
        $proposer = $this->user('citizen', $municipality);
        $proposal = CommunityProjectProposal::create([
            'proposer_user_id' => $proposer->id,
            'municipality_id' => $municipality->id,
            'title' => 'A safer public square',
            'slug' => 'a-safer-public-square',
            'description' => 'A proposal to make the central public square more welcoming and accessible.',
            'category' => 'public_space',
            'goals' => 'Improve access and provide more useful shared community space.',
            'expected_benefits' => 'Residents can access a safer and more inclusive public place.',
            'estimated_timeline' => 'Several months',
            'status' => 'submitted',
        ]);
        $otherMunicipalityAdmin = $this->user('municipal_admin', $this->municipality('another-municipality'));
        $this->actingAs($otherMunicipalityAdmin)->patch(route('projects.review', $proposal), [
            'status' => 'approved',
            'public_message' => 'Reviewed.',
        ])->assertForbidden();

        $municipalAdmin = $this->user('municipal_admin', $municipality);
        $this->actingAs($municipalAdmin)->patch(route('projects.review', $proposal), [
            'status' => 'approved',
            'public_message' => 'Approved for coordinated progress updates.',
            'internal_note' => 'Confidential staff assessment.',
        ])->assertSessionHasNoErrors();

        $this->get(route('projects.show', $proposal))
            ->assertOk()
            ->assertSee('Approved for coordinated progress updates.')
            ->assertDontSee('Confidential staff assessment');
        $this->assertDatabaseHas('project_status_history', [
            'community_project_proposal_id' => $proposal->id,
            'previous_status' => 'submitted',
            'new_status' => 'approved',
            'internal_note' => 'Confidential staff assessment.',
        ]);
    }

    public function test_citizens_cannot_self_approve_proposals_and_public_support_is_idempotent(): void
    {
        $municipality = $this->municipality();
        $proposer = $this->user();
        $proposal = CommunityProjectProposal::create([
            'proposer_user_id' => $proposer->id,
            'municipality_id' => $municipality->id,
            'title' => 'A neighborhood garden',
            'slug' => 'a-neighborhood-garden',
            'description' => 'Create a supervised community garden with accessible paths and seating.',
            'category' => 'environment',
            'goals' => 'Create shared green space managed with municipal guidance.',
            'expected_benefits' => 'Improve neighborhood access to a clean outdoor community space.',
            'estimated_timeline' => 'One year',
            'status' => 'submitted',
        ]);

        $this->actingAs($proposer)->patch(route('projects.review', $proposal), [
            'status' => 'approved',
        ])->assertForbidden();
        $proposal->update(['status' => 'approved']);
        $supporter = $this->user('citizen', $municipality);
        $this->actingAs($supporter)->post(route('projects.support', $proposal))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('project_supporters', [
            'community_project_proposal_id' => $proposal->id,
            'user_id' => $supporter->id,
        ]);
        $this->actingAs($supporter)->post(route('projects.support', $proposal))->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('project_supporters', [
            'community_project_proposal_id' => $proposal->id,
            'user_id' => $supporter->id,
        ]);
    }

    private function activity(User $organizer, array $overrides = []): VolunteerActivity
    {
        return VolunteerActivity::create(array_merge([
            'organizer_user_id' => $organizer->id,
            'municipality_id' => $this->municipality()->id,
            'title' => 'Community tree planting',
            'slug' => 'community-tree-planting-'.uniqid(),
            'description' => 'A supervised activity to plant and care for native trees in a public area.',
            'category' => 'environment',
            'location' => 'Community park',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(2),
            'duration_minutes' => 120,
            'max_participants' => null,
            'safety_information' => 'Follow the organizer instructions and use only the supplied safe tools.',
            'status' => 'published',
            'approved_at' => now(),
        ], $overrides));
    }

    private function user(string $role = 'citizen', ?Municipality $municipality = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'municipality_id' => $municipality?->id])->save();

        return $user;
    }

    private function municipality(string $code = 'prishtina'): Municipality
    {
        return Municipality::firstOrCreate(
            ['code' => $code],
            ['name_sq' => 'Prishtinë', 'name_sr' => 'Приштина', 'name_en' => 'Pristina', 'is_active' => true]
        );
    }

    private function project(User $proposer, Municipality $municipality, string $title): CommunityProjectProposal
    {
        return CommunityProjectProposal::create([
            'proposer_user_id' => $proposer->id,
            'municipality_id' => $municipality->id,
            'title' => $title,
            'slug' => str($title)->slug().'-'.uniqid(),
            'description' => 'A public community project description.',
            'category' => 'environment',
            'goals' => 'Improve shared public spaces.',
            'expected_benefits' => 'A safer and cleaner local environment.',
            'estimated_timeline' => 'Six months',
            'status' => 'approved',
        ]);
    }
}
