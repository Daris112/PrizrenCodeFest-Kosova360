<?php

namespace Tests\Feature;

use App\Models\CommunityCampaign;
use App\Models\CommunityProjectProposal;
use App\Models\MunicipalDepartment;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MunicipalDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
    }

    public function test_municipal_administrator_sees_only_assigned_municipality_dashboard_data_without_department_management(): void
    {
        $prizren = $this->municipality('prizren');
        $prishtina = $this->municipality('prishtin%');
        $admin = $this->user('municipal_admin', $prizren);
        $citizen = User::factory()->create();
        $localReport = $this->report($citizen, $prizren, 'PC-CM-LOCAL-00001', PoliceReport::COMMUNITY_STATUS_SUBMITTED);
        $outsideReport = $this->report($citizen, $prishtina, 'PC-CM-OUTSIDE-0001', PoliceReport::COMMUNITY_STATUS_IN_PROGRESS);
        $this->activity($admin, $prizren, 'Prizren volunteer opportunity');
        $this->activity($admin, $prishtina, 'Prishtina volunteer opportunity');
        $this->campaign($admin, $prizren, 'Prizren campaign');
        $this->campaign($admin, $prishtina, 'Prishtina campaign');
        $this->project($citizen, $prizren, 'Prizren ongoing project', 'in_progress');
        $this->project($citizen, $prishtina, 'Prishtina ongoing project', 'in_progress');
        $this->announcement($admin, $prizren, 'Prizren notice', true);
        $this->announcement($admin, $prishtina, 'Prishtina notice', true);
        MunicipalDepartment::create(['municipality_id' => $prizren->id, 'name' => 'Prizren Public Works', 'is_active' => true]);
        MunicipalDepartment::create(['municipality_id' => $prishtina->id, 'name' => 'Prishtina Public Works', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('municipal.dashboard', ['municipality_id' => $prishtina->id]))
            ->assertOk()
            ->assertSee($prizren->nameFor('en'))
            ->assertDontSee('Prizren Public Works')
            ->assertDontSee('Prishtina Public Works')
            ->assertSee('Prizren volunteer opportunity')
            ->assertDontSee('Prishtina volunteer opportunity')
            ->assertSee('Prizren campaign')
            ->assertDontSee('Prishtina campaign')
            ->assertSee('Prizren notice')
            ->assertDontSee('Prishtina notice')
            ->assertSee('Prizren ongoing project')
            ->assertDontSee('Prishtina ongoing project')
            ->assertSee('Community reports')
            ->assertSee('1');

        $this->assertSame($prizren->id, $admin->fresh()->municipality_id);
        $this->assertSame(PoliceReport::COMMUNITY_STATUS_SUBMITTED, $localReport->fresh()->status);
        $this->assertSame(PoliceReport::COMMUNITY_STATUS_IN_PROGRESS, $outsideReport->fresh()->status);
    }

    public function test_unassigned_municipal_users_and_citizens_cannot_access_the_municipal_dashboard(): void
    {
        $this->actingAs($this->user('municipal_admin'))
            ->get(route('municipal.dashboard'))->assertForbidden();
        $this->actingAs($this->user('municipal_staff'))
            ->get(route('municipal.dashboard'))->assertForbidden();
        $this->actingAs($this->user('citizen', $this->municipality('prizren')))
            ->get(route('municipal.dashboard'))->assertForbidden();
    }

    public function test_assigned_staff_gets_permitted_dashboard_sections_but_not_project_controls(): void
    {
        $prizren = $this->municipality('prizren');
        $staff = $this->user('municipal_staff', $prizren);

        $this->actingAs($staff)->get(route('municipal.dashboard'))
            ->assertOk()
            ->assertSee(__('municipal.dashboard.manage_reports'))
            ->assertSee(__('municipal.dashboard.manage_activities'))
            ->assertDontSee(__('municipal.dashboard.manage_projects'))
            ->assertDontSee(__('municipal.dashboard.manage_departments'))
            ->assertDontSee(__('language_intelligence.nav'))
            ->assertDontSee(__('navigation.dashboard_departments_rules'));

        $this->actingAs($staff)->get(route('projects.review.queue'))->assertForbidden();
        $this->actingAs($staff)->get(route('projects.create'))->assertForbidden();
    }

    public function test_municipality_record_ids_and_police_report_endpoints_remain_isolated(): void
    {
        $prizren = $this->municipality('prizren');
        $prishtina = $this->municipality('prishtin%');
        $admin = $this->user('municipal_admin', $prizren);
        $citizen = User::factory()->create();
        $otherReport = $this->report($citizen, $prishtina, 'PC-CM-OTHER-00001', PoliceReport::COMMUNITY_STATUS_SUBMITTED);
        $policeReport = PoliceReport::create([
            'reference' => 'PC-PL-OTHER-00001', 'user_id' => $citizen->id, 'category' => 'other',
            'title' => 'Private police report', 'description' => 'Sensitive police-only record.',
            'status' => 'submitted', 'is_anonymous' => false, 'report_type' => PoliceReport::REPORT_TYPE_POLICE,
        ]);

        $this->actingAs($admin)->get(route('community.reports.show', $otherReport))->assertForbidden();
        $this->get(route('community.staff.reports.index'))->assertOk()->assertDontSee($otherReport->reference);
        $this->get(route('police.staff.reports.index'))->assertForbidden();
        $this->get(route('police.reports.show', $policeReport))->assertForbidden();
    }

    public function test_super_administrator_can_open_a_municipal_context_without_changing_account_assignment(): void
    {
        $prizren = $this->municipality('prizren');
        $prishtina = $this->municipality('prishtin%');
        $superAdmin = $this->user('super_admin');
        $this->activity($superAdmin, $prizren, 'Prizren superadmin activity');
        $this->activity($superAdmin, $prishtina, 'Prishtina superadmin activity');
        $this->project($superAdmin, $prizren, 'Prizren queued project', 'submitted');
        $this->project($superAdmin, $prishtina, 'Prishtina queued project', 'submitted');
        $this->announcement($superAdmin, $prizren, 'Prizren draft announcement', false);
        $this->announcement($superAdmin, $prishtina, 'Prishtina draft announcement', false);

        $this->actingAs($superAdmin)->get(route('municipal.dashboard'))->assertForbidden();
        $this->get(route('municipal.dashboard', ['municipality_id' => $prizren->id]))->assertForbidden();
        $this->get(route('volunteering.organizer', ['municipality_id' => $prizren->id]))
            ->assertOk()->assertSee('Prizren superadmin activity')->assertDontSee('Prishtina superadmin activity');
        $this->get(route('projects.review.queue', ['municipality_id' => $prizren->id]))
            ->assertOk()->assertSee('Prizren queued project')->assertDontSee('Prishtina queued project');
        $this->get(route('community.announcements.manage', ['municipality_id' => $prizren->id]))
            ->assertOk()->assertSee('Prizren draft announcement')->assertDontSee('Prishtina draft announcement');

        $this->assertNull($superAdmin->fresh()->municipality_id);
    }

    public function test_municipal_content_creation_cannot_change_the_administrators_municipality(): void
    {
        $prizren = $this->municipality('prizren');
        $prishtina = $this->municipality('prishtin%');
        $admin = $this->user('municipal_admin', $prizren);
        $startsAt = now()->addDays(4);

        $this->actingAs($admin)->get(route('volunteering.activities.create'))
            ->assertOk()->assertSee('name="municipality_id" value="'.$prizren->id.'"', false);
        $this->get(route('volunteering.campaigns.create'))
            ->assertOk()->assertSee('name="municipality_id" value="'.$prizren->id.'"', false);

        $this->actingAs($admin)->post(route('volunteering.activities.store'), [
            'municipality_id' => $prishtina->id,
            'title' => 'Attempted cross municipality activity',
            'description' => 'An activity description long enough for request validation.',
            'category' => 'environment', 'location' => 'Public park',
            'starts_at' => $startsAt->format('Y-m-d\\TH:i'),
            'ends_at' => $startsAt->copy()->addHours(2)->format('Y-m-d\\TH:i'),
            'duration_minutes' => 120, 'safety_information' => 'Follow the organizer instructions and remain in public areas.',
        ])->assertSessionHasErrors('municipality_id');
        $this->assertDatabaseMissing('volunteer_activities', ['title' => 'Attempted cross municipality activity']);

        $this->post(route('volunteering.activities.store'), [
            'municipality_id' => $prizren->id,
            'title' => 'Authorized Prizren activity',
            'description' => 'An activity description long enough for request validation.',
            'category' => 'environment', 'location' => 'Public park',
            'starts_at' => $startsAt->format('Y-m-d\\TH:i'),
            'ends_at' => $startsAt->copy()->addHours(2)->format('Y-m-d\\TH:i'),
            'duration_minutes' => 120, 'safety_information' => 'Follow the organizer instructions and remain in public areas.',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('volunteer_activities', [
            'title' => 'Authorized Prizren activity', 'municipality_id' => $prizren->id, 'status' => 'pending_review',
        ]);

        $this->post(route('volunteering.campaigns.store'), [
            'municipality_id' => $prishtina->id,
            'title' => 'Attempted cross municipality campaign',
            'description' => 'A campaign description long enough for request validation.',
            'starts_on' => today()->addDays(3)->toDateString(),
            'ends_on' => today()->addDays(10)->toDateString(),
        ])->assertSessionHasErrors('municipality_id');
        $this->assertDatabaseMissing('community_campaigns', ['title' => 'Attempted cross municipality campaign']);
        $this->post(route('volunteering.campaigns.store'), [
            'municipality_id' => $prizren->id, 'title' => 'Authorized Prizren campaign',
            'description' => 'A campaign description long enough for request validation.',
            'starts_on' => today()->addDays(3)->toDateString(),
            'ends_on' => today()->addDays(10)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('community_campaigns', [
            'title' => 'Authorized Prizren campaign', 'municipality_id' => $prizren->id, 'status' => 'pending_review',
        ]);

        $this->post(route('community.announcements.store'), [
            'municipality_id' => $prishtina->id, 'title' => 'Attempted outside notice',
            'description' => 'An announcement description long enough to pass the validation rules.',
            'category' => 'works', 'is_published' => '0',
        ])->assertSessionHasErrors('municipality_id');
        $this->assertDatabaseMissing('municipality_announcements', ['title' => 'Attempted outside notice']);

        $this->post(route('community.announcements.store'), [
            'municipality_id' => $prizren->id, 'title' => 'Authorized Prizren notice',
            'description' => 'An announcement description long enough to pass the validation rules.',
            'category' => 'works', 'is_published' => '0',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('municipality_announcements', [
            'title' => 'Authorized Prizren notice', 'municipality_id' => $prizren->id, 'is_published' => false,
        ]);

        $this->post(route('projects.store'), [
            'municipality_id' => $prishtina->id, 'title' => 'Attempted outside project',
            'description' => str_repeat('Public project description. ', 2), 'category' => 'environment',
            'goals' => 'Build a shared and accessible green space.',
            'expected_benefits' => 'Residents will have a safer and cleaner public place.',
            'estimated_timeline' => 'Six months',
        ])->assertSessionHasErrors('municipality_id');
        $this->assertDatabaseMissing('community_project_proposals', ['title' => 'Attempted outside project']);
        $this->post(route('projects.store'), [
            'municipality_id' => $prizren->id, 'title' => 'Authorized Prizren project',
            'description' => str_repeat('Public project description. ', 2), 'category' => 'environment',
            'goals' => 'Build a shared and accessible green space.',
            'expected_benefits' => 'Residents will have a safer and cleaner public place.',
            'estimated_timeline' => 'Six months',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('community_project_proposals', [
            'title' => 'Authorized Prizren project', 'municipality_id' => $prizren->id, 'status' => 'submitted',
        ]);
    }

    private function municipality(string $code): Municipality
    {
        return Municipality::query()->where('code', 'like', $code)->firstOrFail();
    }

    private function user(string $role, ?Municipality $municipality = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'municipality_id' => $municipality?->id])->save();

        return $user;
    }

    private function report(User $citizen, Municipality $municipality, string $reference, string $status): PoliceReport
    {
        return PoliceReport::create([
            'reference' => $reference,
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'user_id' => $citizen->id,
            'category' => 'damaged-roads',
            'title' => 'Community issue in '.$municipality->name_en,
            'description' => 'A community infrastructure report.',
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'status' => $status,
            'is_anonymous' => false,
        ]);
    }

    private function activity(User $organizer, Municipality $municipality, string $title): VolunteerActivity
    {
        return VolunteerActivity::create([
            'organizer_user_id' => $organizer->id, 'municipality_id' => $municipality->id,
            'title' => $title, 'slug' => str($title)->slug().'-'.uniqid(),
            'description' => 'A supervised municipal volunteer activity.', 'category' => 'environment',
            'location' => 'Public park', 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHours(2),
            'duration_minutes' => 120, 'safety_information' => 'Follow the organizer instructions.',
            'status' => 'published', 'approved_at' => now(),
        ]);
    }

    private function campaign(User $organizer, Municipality $municipality, string $title): CommunityCampaign
    {
        return CommunityCampaign::create([
            'organizer_user_id' => $organizer->id, 'municipality_id' => $municipality->id,
            'title' => $title, 'slug' => str($title)->slug().'-'.uniqid(), 'description' => 'A local campaign.',
            'starts_on' => today(), 'ends_on' => today()->addDays(10), 'status' => 'published', 'approved_at' => now(),
        ]);
    }

    private function project(User $proposer, Municipality $municipality, string $title, string $status): CommunityProjectProposal
    {
        return CommunityProjectProposal::create([
            'proposer_user_id' => $proposer->id, 'municipality_id' => $municipality->id,
            'title' => $title, 'slug' => str($title)->slug().'-'.uniqid(), 'description' => 'A community project.',
            'category' => 'environment', 'goals' => 'Improve the shared public space.',
            'expected_benefits' => 'A cleaner and safer community area.', 'estimated_timeline' => 'Six months',
            'status' => $status,
        ]);
    }

    private function announcement(User $creator, Municipality $municipality, string $title, bool $published): MunicipalityAnnouncement
    {
        return MunicipalityAnnouncement::create([
            'municipality_id' => $municipality->id, 'created_by_user_id' => $creator->id,
            'approved_by_user_id' => $published ? $creator->id : null, 'title' => $title,
            'description' => 'Local municipal information for residents.', 'category' => 'works',
            'published_at' => $published ? now() : null, 'is_published' => $published,
        ]);
    }
}
