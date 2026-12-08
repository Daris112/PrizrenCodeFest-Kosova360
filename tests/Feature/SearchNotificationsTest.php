<?php

namespace Tests\Feature;

use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\MunicipalityLocality;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Notifications\PoliceReportUpdated;
use App\Notifications\TogetherKosovoNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class SearchNotificationsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('array', config('cache.default'));
        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_search_excludes_other_citizens_private_reports_and_only_uses_public_summaries(): void
    {
        $owner = User::factory()->create();
        $otherCitizen = User::factory()->create();
        $private = $this->report($owner, [
            'title' => 'PrivateTerm confidential incident',
            'description' => 'Private narrative that should not be disclosed.',
        ]);
        $public = $this->report($owner, [
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'title' => 'InternalTitle confidential detail',
            'description' => 'InternalDescription private narrative.',
            'public_title' => 'PublicTerm approved park issue',
            'public_description' => 'A safe public summary for the neighborhood.',
            'is_public' => true,
            'public_approved_at' => now(),
        ]);

        $this->getJson(route('search.suggestions', ['q' => 'PrivateTerm']))
            ->assertOk()
            ->assertJsonCount(0, 'results');

        $this->actingAs($otherCitizen)
            ->getJson(route('search.suggestions', ['q' => 'PrivateTerm']))
            ->assertOk()
            ->assertJsonCount(0, 'results');

        $this->actingAs($owner)
            ->getJson(route('search.suggestions', ['q' => 'PrivateTerm']))
            ->assertOk()
            ->assertJsonFragment(['title' => $private->title]);

        $this->getJson(route('search.suggestions', ['q' => 'PublicTerm']))
            ->assertOk()
            ->assertJsonFragment(['title' => $public->public_title])
            ->assertDontSee('InternalTitle')
            ->assertDontSee('InternalDescription');

        $this->get(route('search.index', ['q' => 'PublicTerm']))
            ->assertOk()
            ->assertSee($public->public_title)
            ->assertDontSee('InternalTitle');
    }

    public function test_municipal_staff_search_is_limited_to_their_own_municipality(): void
    {
        $assignedMunicipality = $this->municipality('municipality-search-a');
        $otherMunicipality = $this->municipality('municipality-search-b');
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $assignedMunicipality->id])->save();
        $first = $this->report(User::factory()->create(), [
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => $assignedMunicipality->id,
            'title' => 'ScopeTerm assigned municipality issue',
        ]);
        $second = $this->report(User::factory()->create(), [
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => $otherMunicipality->id,
            'title' => 'ScopeTerm other municipality issue',
        ]);

        $response = $this->actingAs($staff)
            ->getJson(route('search.suggestions', ['q' => 'ScopeTerm']))
            ->assertOk()
            ->assertJsonFragment(['title' => $first->title])
            ->assertDontSee($second->title);

        $this->assertCount(1, $response->json('results'));
    }

    public function test_search_validation_and_search_page_render(): void
    {
        $this->getJson(route('search.suggestions', ['q' => 'x']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('q');

        $this->get(route('search.index', ['q' => '']))
            ->assertOk()
            ->assertSee('Search Kosova360');
    }

    public function test_municipality_search_matches_all_supported_names_and_tolerates_empty_translations(): void
    {
        $municipality = $this->municipality('translated-name-search');
        $municipality->update([
            'name_en' => 'English Search City',
            'name_sq' => 'Albanian Search City',
            'name_sr' => 'Serbian Search City',
            'name_bs' => 'Bosnian Search City',
            'name_tr' => 'Turkish Search City',
        ]);
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);

        foreach (['English', 'Albanian', 'Serbian', 'Bosnian', 'Turkish'] as $languageTerm) {
            $response = $this->actingAs($citizen)
                ->getJson(route('search.suggestions', ['q' => $languageTerm.' Search']))
                ->assertOk()
                ->assertJsonFragment(['type' => 'municipalities', 'title' => 'Albanian Search City']);

            $this->assertCount(1, $response->json('results'));
        }

        $municipality->update(['name_bs' => null, 'name_tr' => '']);

        $this->actingAs($citizen)
            ->getJson(route('search.suggestions', ['q' => 'English Search']))
            ->assertOk()
            ->assertJsonFragment(['type' => 'municipalities', 'title' => 'Albanian Search City']);
    }

    public function test_public_community_directory_filters_by_multiple_public_fields(): void
    {
        $municipality = $this->municipality('community-filter-a');
        $otherMunicipality = $this->municipality('community-filter-b');
        $locality = MunicipalityLocality::query()->create([
            'municipality_id' => $municipality->id,
            'name' => 'Old Bazaar',
            'type' => 'neighborhood',
            'is_active' => true,
        ]);
        $publicIssue = $this->report(User::factory()->create(), [
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => $municipality->id,
            'municipality_locality_id' => $locality->id,
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'public_title' => 'FilterTerm streetlight issue',
            'public_description' => 'A reviewed light outage near the public square.',
            'public_location_description' => 'Old Bazaar',
            'is_public' => true,
            'public_approved_at' => now(),
        ]);
        $otherIssue = $this->report(User::factory()->create(), [
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => $otherMunicipality->id,
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'public_title' => 'FilterTerm distant issue',
            'public_description' => 'Another reviewed public issue.',
            'is_public' => true,
            'public_approved_at' => now(),
        ]);

        $this->get(route('community.directory', [
            'q' => 'FilterTerm',
            'municipality' => $municipality->id,
            'locality' => 'Bazaar',
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
        ]))
            ->assertOk()
            ->assertSee($publicIssue->public_title)
            ->assertDontSee($otherIssue->public_title);
    }

    public function test_search_does_not_return_an_invalidated_public_community_report(): void
    {
        $owner = User::factory()->create();
        $invalid = $this->report($owner, [
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'title' => 'Private invalid report title',
            'description' => 'Private invalid report description.',
            'public_title' => 'InvalidatedPublicTerm should not appear',
            'public_description' => 'This public summary was invalidated.',
            'status' => PoliceReport::COMMUNITY_STATUS_INVALID,
            'is_public' => true,
            'public_approved_at' => now(),
        ]);

        $this->getJson(route('search.suggestions', ['q' => 'InvalidatedPublicTerm']))
            ->assertOk()
            ->assertJsonCount(0, 'results')
            ->assertJsonMissing(['title' => $invalid->public_title]);
    }

    public function test_volunteer_activity_filters_enforce_capacity_and_publication(): void
    {
        $municipality = $this->municipality('activity-filter');
        $organizer = User::factory()->create();
        $organizer->forceFill(['role' => 'volunteer_organizer'])->save();
        $available = $this->activity($organizer, $municipality, [
            'title' => 'ActivityFilterTerm safe activity',
            'max_participants' => 3,
        ]);
        $full = $this->activity($organizer, $municipality, [
            'title' => 'ActivityFilterTerm full activity',
            'max_participants' => 1,
        ]);
        $full->registrations()->create([
            'user_id' => User::factory()->create()->id,
            'status' => 'registered',
            'registered_at' => now(),
        ]);
        $this->activity($organizer, $municipality, [
            'title' => 'ActivityFilterTerm unpublished activity',
            'status' => 'pending_review',
            'approved_at' => null,
        ]);

        $this->get(route('volunteering.activities', [
            'q' => 'ActivityFilterTerm',
            'municipality' => $municipality->id,
            'organizer' => $organizer->name,
            'availability' => 'available',
        ]))
            ->assertOk()
            ->assertSee($available->title)
            ->assertDontSee($full->title)
            ->assertDontSee('unpublished activity');
    }

    public function test_notification_ownership_read_actions_and_preference_are_enforced(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $report = $this->report($owner);
        $owner->notify(new PoliceReportUpdated($report, PoliceReport::STATUS_RECEIVED));
        $notification = $owner->notifications()->firstOrFail();

        $this->actingAs($owner)
            ->getJson(route('notifications.unread-count'))
            ->assertOk()
            ->assertJsonPath('count', 1);

        $this->actingAs($other)
            ->patch(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('A report status changed');

        $this->actingAs($owner)
            ->put(route('notifications.preferences.update'), [
                'preferences' => [
                    'police_reports' => '0',
                    'community_reports' => '1',
                    'volunteering' => '1',
                    'projects' => '1',
                    'announcements' => '1',
                    'report_response_emails' => '1',
                ],
            ])
            ->assertRedirect();

        $owner->refresh();
        $this->assertFalse($owner->receivesInAppNotification('police_reports'));
        $owner->notify(new PoliceReportUpdated($report, PoliceReport::STATUS_UNDER_REVIEW));
        $this->assertDatabaseCount('notifications', 1);

        $this->actingAs($owner)
            ->post(route('notifications.read-all'))
            ->assertRedirect();
        $this->assertSame(0, $owner->unreadNotifications()->count());
    }

    public function test_activity_registration_generates_database_notifications_for_participant_and_organizer(): void
    {
        $municipality = $this->municipality('activity-notification');
        $organizer = User::factory()->create();
        $organizer->forceFill(['role' => 'volunteer_organizer'])->save();
        $volunteer = User::factory()->create();
        $activity = $this->activity($organizer, $municipality);

        $this->actingAs($volunteer)
            ->post(route('volunteering.activities.register', $activity), ['safety_acknowledged' => '1'])
            ->assertRedirect();

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $volunteer->id,
            'type' => TogetherKosovoNotification::class,
        ]);
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $organizer->id,
            'type' => TogetherKosovoNotification::class,
        ]);
    }

    public function test_project_discovery_only_shows_publicly_visible_projects(): void
    {
        $municipality = $this->municipality('project-visibility');
        $proposer = User::factory()->create();
        $publicProject = $this->project($proposer, $municipality, 'approved');
        $pendingProject = $this->project($proposer, $municipality, 'submitted');
        $rejectedProject = $this->project($proposer, $municipality, 'rejected');

        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee($publicProject->title)
            ->assertDontSee($pendingProject->title)
            ->assertDontSee($rejectedProject->title);

        $this->get(route('projects.show', $rejectedProject))->assertNotFound();
        $this->actingAs(User::factory()->create())->get(route('projects.show', $rejectedProject))->assertNotFound();
        $this->actingAs($proposer)->get(route('projects.show', $rejectedProject))->assertOk()->assertSee($rejectedProject->title);
        $reviewer = User::factory()->create();
        $reviewer->forceFill(['role' => 'municipal_admin', 'municipality_id' => $municipality->id])->save();
        $this->actingAs($reviewer)->get(route('projects.show', $rejectedProject))->assertOk()->assertSee($rejectedProject->title);
    }

    private function report(User $user, array $attributes = []): PoliceReport
    {
        $user->forceFill(['role' => 'citizen'])->save();

        return PoliceReport::query()->create(array_merge([
            'reference' => 'PC-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'user_id' => $user->id,
            'category' => 'other',
            'title' => 'Test report',
            'description' => 'Test report description.',
            'status' => PoliceReport::STATUS_SUBMITTED,
            'is_anonymous' => false,
        ], $attributes));
    }

    private function municipality(string $code): Municipality
    {
        return Municipality::query()->create([
            'code' => $code,
            'name_sq' => 'Komuna',
            'name_sr' => 'Opština',
            'name_en' => 'Municipality',
            'is_active' => true,
        ]);
    }

    private function project(User $proposer, Municipality $municipality, string $status): CommunityProjectProposal
    {
        return CommunityProjectProposal::query()->create([
            'proposer_user_id' => $proposer->id,
            'municipality_id' => $municipality->id,
            'title' => 'Project '.$status.' '.Str::random(6),
            'slug' => 'project-'.$status.'-'.Str::random(8),
            'description' => 'Description.',
            'category' => 'community_support',
            'goals' => 'Goals.',
            'expected_benefits' => 'Benefits.',
            'estimated_timeline' => 'Three months',
            'status' => $status,
        ]);
    }

    private function activity(User $organizer, Municipality $municipality, array $attributes = []): VolunteerActivity
    {
        return VolunteerActivity::query()->create(array_merge([
            'organizer_user_id' => $organizer->id,
            'municipality_id' => $municipality->id,
            'title' => 'Volunteer activity '.Str::random(8),
            'slug' => 'activity-'.Str::random(12),
            'description' => 'A safe community activity.',
            'category' => 'environment',
            'location' => 'Public park',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(2),
            'duration_minutes' => 120,
            'max_participants' => null,
            'safety_information' => 'Follow the organizer instructions.',
            'status' => 'published',
            'approved_at' => now(),
        ], $attributes));
    }
}
