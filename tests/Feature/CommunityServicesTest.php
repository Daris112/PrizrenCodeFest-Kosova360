<?php

namespace Tests\Feature;

use App\Models\CommunityCategory;
use App\Models\CommunityRoutingRule;
use App\Models\MunicipalDepartment;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\User;
use App\Notifications\PoliceReportUpdated;
use App\Notifications\ReportMarkedInvalid;
use App\Services\DuplicateDetectionService;
use App\Support\SupportedLocale;
use Database\Seeders\CommunityReferenceSeeder;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CommunityServicesTest extends TestCase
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
        app(CommunityReferenceSeeder::class)->run();
    }

    public function test_citizen_can_submit_a_private_community_report_with_a_private_photo(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $department = MunicipalDepartment::create([
            'municipality_id' => $municipality->id,
            'name' => 'Public works',
            'is_active' => true,
        ]);
        CommunityRoutingRule::create([
            'municipality_id' => $municipality->id,
            'community_category_id' => $category->id,
            'municipal_department_id' => $department->id,
            'external_institution' => 'Regional public utility',
            'is_active' => true,
        ]);

        $response = $this->actingAs($citizen)->post(route('community.reports.store'), $this->reportData($municipality, $category, [
            'photos' => [UploadedFile::fake()->image('road.jpg')],
            'latitude' => '42.6629',
            'longitude' => '21.1655',
            'location_confirmed' => '1',
        ]));

        $report = PoliceReport::query()->firstOrFail();
        $response->assertRedirect(route('community.reports.show', $report));
        $this->assertSame(PoliceReport::REPORT_TYPE_COMMUNITY, $report->report_type);
        $this->assertSame($municipality->id, $report->municipality_id);
        $this->assertSame($municipality->name_sq, $report->municipality);
        $this->assertSame(PoliceReport::COMMUNITY_STATUS_SUBMITTED, $report->status);
        $this->assertSame($department->id, $report->municipal_department_id);
        $this->assertSame('Regional public utility', $report->referred_institution);
        $this->assertFalse($report->is_public);
        $this->assertSame($citizen->id, $report->user_id);
        Storage::disk('local')->assertExists($report->attachments()->firstOrFail()->path);

        $this->get(route('community.reports.show', $report))
            ->assertOk()
            ->assertSee($report->latitude)
            ->assertDontSee('Regional public utility');
        $this->get(route('community.directory'))->assertDontSee($report->title);
    }

    public function test_community_report_requires_a_municipality_and_keeps_the_selected_active_record(): void
    {
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();

        $this->actingAs($citizen)
            ->from(route('community.reports.create'))
            ->post(route('community.reports.store'), $this->reportData($municipality, $category, [
                'municipality_id' => '',
            ]))
            ->assertRedirect(route('community.reports.create'))
            ->assertSessionHasErrors(['municipality_id' => __('report_moderation.municipality_required')]);

        $this->assertDatabaseCount('police_reports', 0);
        $this->actingAs($citizen)->get(route('community.reports.create'))
            ->assertOk()
            ->assertSee('name="municipality_id"', false)
            ->assertSee('required', false);
    }

    public function test_community_video_is_stored_privately_and_visible_only_with_report_access(): void
    {
        Storage::fake('local');
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $otherMunicipality = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();

        $response = $this->actingAs($citizen)
            ->withHeader('Accept', 'application/json')
            ->post(route('community.reports.store'), $this->reportData($municipality, $category, [
                'photos' => [],
                'videos' => [$this->fakeMp4()],
            ]))
            ->assertOk();

        $report = PoliceReport::query()->firstOrFail();
        $response->assertJsonPath('redirect', route('community.reports.show', $report));
        $video = $report->attachments()->where('mime_type', 'video/mp4')->firstOrFail();
        $this->assertSame('local', $video->disk);
        Storage::disk('local')->assertExists($video->path);
        $this->assertStringStartsWith('community-reports/'.$report->reference.'/', $video->path);

        $this->actingAs($citizen)->get(route('community.reports.index'))
            ->assertOk()
            ->assertSee('pc-report-history-card', false);

        $this->actingAs($citizen)->get(route('community.reports.show', $report))
            ->assertOk()
            ->assertSee('<video controls', false)
            ->assertSee(route('community.reports.attachments.preview', [$report, $video]));

        $administrator = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $previewResponse = $this->actingAs($administrator)
            ->get(route('community.reports.attachments.preview', [$report, $video]))
            ->assertOk()
            ->assertHeader('Content-Type', 'video/mp4');
        $this->assertStringContainsString('private', $previewResponse->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $previewResponse->headers->get('Cache-Control'));

        $otherAdministrator = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $otherMunicipality->id]);
        $this->actingAs($otherAdministrator)
            ->get(route('community.reports.attachments.preview', [$report, $video]))
            ->assertForbidden();

        $policeAdministrator = User::factory()->create(['role' => 'police_admin', 'municipality_id' => $municipality->id]);
        $this->actingAs($policeAdministrator)
            ->get(route('community.reports.attachments.preview', [$report, $video]))
            ->assertForbidden();
    }

    public function test_community_video_validation_rejects_disguised_and_oversized_uploads(): void
    {
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();

        $this->actingAs($citizen)
            ->from(route('community.reports.create'))
            ->post(route('community.reports.store'), $this->reportData($municipality, $category, [
                'videos' => [UploadedFile::fake()->createWithContent('script.mp4', '<?php echo "not a video";')],
            ]))
            ->assertRedirect(route('community.reports.create'))
            ->assertSessionHasErrors('videos.0');

        $this->actingAs($citizen)
            ->from(route('community.reports.create'))
            ->post(route('community.reports.store'), $this->reportData($municipality, $category, [
                'videos' => [UploadedFile::fake()->create('too-large.mp4', 51201, 'video/mp4')],
            ]))
            ->assertRedirect(route('community.reports.create'))
            ->assertSessionHasErrors('videos.0');
    }

    public function test_community_admin_can_invalidate_and_restore_a_report_and_notify_only_its_reporter(): void
    {
        Notification::fake();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $owner = User::factory()->create();
        $administrator = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $unrelatedUser = User::factory()->create();
        $report = $this->createCommunityReport($owner, $municipality, $category);
        $reason = 'The submitted details do not describe a genuine community issue.';

        $this->actingAs($administrator)->post(route('community.staff.reports.invalidate', $report), [
            'reason' => $reason,
            'confirm_invalidation' => '1',
        ])->assertRedirect(route('community.staff.reports.invalidated.show', $report));

        $report->refresh();
        $this->assertSame(PoliceReport::COMMUNITY_STATUS_INVALID, $report->status);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'previous_status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'new_status' => PoliceReport::COMMUNITY_STATUS_INVALID,
            'description' => $reason,
            'staff_user_id' => $administrator->id,
            'action' => 'invalid',
            'is_internal' => false,
        ]);
        Notification::assertSentTo($owner, ReportMarkedInvalid::class);
        Notification::assertNotSentTo($unrelatedUser, ReportMarkedInvalid::class);
        $this->actingAs($owner)->get(route('community.reports.show', $report))->assertNotFound();
        $this->actingAs($administrator)->get(route('community.staff.reports.index'))->assertDontSee($report->reference);
        $this->actingAs($administrator)->get(route('community.staff.reports.invalidated.show', $report))
            ->assertOk()->assertSee(__('report_moderation.invalid_status'))->assertSee($reason);
        $this->actingAs($owner)->get(route('community.staff.reports.invalidated.index'))->assertForbidden();

        $restoreReason = 'A second review confirmed that the issue is genuine.';
        $this->actingAs($administrator)->post(route('community.staff.reports.restore-validity', $report), [
            'reason' => $restoreReason,
            'confirm_restoration' => '1',
        ])->assertRedirect(route('community.reports.show', $report));

        $report->refresh();
        $this->assertSame(PoliceReport::COMMUNITY_STATUS_SUBMITTED, $report->status);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'previous_status' => PoliceReport::COMMUNITY_STATUS_INVALID,
            'new_status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'description' => $restoreReason,
            'staff_user_id' => $administrator->id,
            'action' => 'validity_restored',
            'is_internal' => false,
        ]);
    }

    public function test_community_staff_cannot_invalidate_reports(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $owner = User::factory()->create();
        $staff = User::factory()->create(['role' => 'municipal_staff', 'municipality_id' => $municipality->id]);
        $report = $this->createCommunityReport($owner, $municipality, $category);

        $this->actingAs($staff)->post(route('community.staff.reports.invalidate', $report), [
            'reason' => 'This user is not an administrator.',
            'confirm_invalidation' => '1',
        ])->assertForbidden();

        $otherMunicipality = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $otherAdministrator = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $otherMunicipality->id]);
        $this->actingAs($otherAdministrator)->post(route('community.staff.reports.invalidate', $report), [
            'reason' => 'An administrator from another municipality cannot act here.',
            'confirm_invalidation' => '1',
        ])->assertForbidden();

        $this->assertSame(PoliceReport::COMMUNITY_STATUS_SUBMITTED, $report->fresh()->status);
    }

    public function test_invalid_community_report_cannot_be_approved_for_publication(): void
    {
        $owner = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $administrator = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        $report = $this->createCommunityReport($owner, $municipality, $category, [
            'status' => PoliceReport::COMMUNITY_STATUS_INVALID,
        ]);

        $this->actingAs($administrator)
            ->post(route('community.staff.reports.approve', $report), [
                'public_title' => 'Reviewed public title',
                'public_description' => 'A public summary with enough detail for the validation rules.',
                'public_location_description' => 'Near the community center',
                'is_public' => '1',
            ])
            ->assertStatus(409);

        $report->refresh();
        $this->assertSame(PoliceReport::COMMUNITY_STATUS_INVALID, $report->status);
        $this->assertFalse($report->is_public);
        $this->assertDatabaseMissing('police_report_updates', [
            'police_report_id' => $report->id,
            'action' => 'public_approval',
        ]);
    }

    public function test_municipal_staff_can_save_and_reopen_manual_assignment_details(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $otherMunicipality = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $owner = User::factory()->create();
        $staff = User::factory()->create(['name' => 'Arta Berisha']);
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $municipality->id])->save();
        $department = MunicipalDepartment::create([
            'municipality_id' => $municipality->id,
            'name' => 'Public works',
            'is_active' => true,
        ]);
        $report = $this->createCommunityReport($owner, $municipality, $category, [
            'municipal_department_id' => $department->id,
            'assigned_to_user_id' => $staff->id,
            'referred_institution' => 'Legacy referral office',
        ]);

        $this->actingAs($staff)->get(route('community.reports.show', $report))
            ->assertOk()
            ->assertSee('Public works')
            ->assertSee('Arta Berisha')
            ->assertSee('Legacy referral office');

        $this->actingAs($staff)->patch(route('community.staff.reports.assignment', $report), [
            'municipal_department_name' => 'Public works',
            'assigned_to_name' => 'Arta Berisha',
            'referred_institution' => 'Regional Water Utility',
        ])->assertRedirect();

        $report->refresh();
        $this->assertSame('Public works', $report->municipal_department_name);
        $this->assertSame($department->id, $report->municipal_department_id);
        $this->assertSame('Arta Berisha', $report->assigned_to_name);
        $this->assertSame($staff->id, $report->assigned_to_user_id);
        $this->assertSame('Regional Water Utility', $report->referred_institution);
        $this->assertArrayNotHasKey('municipal_department_name', $report->toArray());
        $this->assertArrayNotHasKey('assigned_to_name', $report->toArray());
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'action' => 'assignment',
            'is_internal' => true,
        ]);

        $this->get(route('community.reports.show', $report))
            ->assertOk()
            ->assertSee('Public works')
            ->assertSee('Arta Berisha')
            ->assertSee('Regional Water Utility');

        $this->patch(route('community.staff.reports.assignment', $report), [
            'municipal_department_name' => 'Community maintenance and public works',
            'assigned_to_name' => 'Arta B.',
            'referred_institution' => 'Regional Water Utility',
        ])->assertRedirect();
        $report->refresh();
        $this->assertSame('Community maintenance and public works', $report->municipal_department_name);
        $this->assertNull($report->municipal_department_id);
        $this->assertSame('Arta B.', $report->assigned_to_name);
        $this->assertNull($report->assigned_to_user_id);

        $this->get(route('community.reports.show', $report))
            ->assertOk()
            ->assertSee('Community maintenance and public works')
            ->assertSee('Arta B.');

        $otherAdmin = User::factory()->create();
        $otherAdmin->forceFill(['role' => 'municipal_admin', 'municipality_id' => $otherMunicipality->id])->save();
        $this->actingAs($otherAdmin)->patch(route('community.staff.reports.assignment', $report), [
            'municipal_department_name' => 'Unauthorized department',
            'assigned_to_name' => 'Unauthorized person',
        ])->assertForbidden();
        $this->assertDatabaseMissing('police_reports', [
            'id' => $report->id,
            'municipal_department_name' => 'Unauthorized department',
        ]);
    }

    public function test_manual_assignment_fields_enforce_length_limits(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $owner = User::factory()->create();
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $municipality->id])->save();
        $report = $this->createCommunityReport($owner, $municipality, $category);

        $this->actingAs($staff)->patch(route('community.staff.reports.assignment', $report), [
            'municipal_department_name' => str_repeat('D', 161),
            'assigned_to_name' => str_repeat('A', 161),
            'referred_institution' => str_repeat('I', 161),
        ])->assertSessionHasErrors(['municipal_department_name', 'assigned_to_name', 'referred_institution']);
    }

    public function test_community_form_renders_the_expanded_categories_and_conditional_details(): void
    {
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->get(route('community.reports.create'))
            ->assertOk()
            ->assertSee('Roads and transportation')
            ->assertSee('Animals and animal welfare')
            ->assertSee('Damaged sidewalks')
            ->assertSee('Streetlights not working')
            ->assertSee('data-community-detail-group="roads"', false)
            ->assertSee('data-community-detail-group="animals"', false)
            ->assertSee('name="locality_text"', false)
            ->assertDontSee('data-community-locality', false);
    }

    public function test_community_report_category_labels_support_albanian_serbian_and_english(): void
    {
        $citizen = User::factory()->create();

        $this->actingAs($citizen)
            ->get(route('community.reports.create'))
            ->assertOk()
            ->assertSee('Roads and transportation')
            ->assertSee('Potholes');

        $this->get(route('language.switch', ['locale' => 'sq', 'return' => 'community.reports.create']))
            ->assertRedirect(route('community.reports.create'));
        $this->get(route('community.reports.create'))
            ->assertOk()
            ->assertSee('Rrugë dhe transport')
            ->assertSee('Gropa në rrugë');

        $this->get(route('language.switch', ['locale' => 'sr', 'return' => 'community.reports.create']))
            ->assertRedirect(route('community.reports.create'));
        $this->get(route('community.reports.create'))
            ->assertOk()
            ->assertSee('Putevi i prevoz')
            ->assertSee('Рупе на путу');
    }

    public function test_community_report_requires_a_map_pin_even_with_text_location(): void
    {
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'roads-transportation')->firstOrFail();

        $this->actingAs($citizen)
            ->from(route('community.reports.create'))
            ->post(route('community.reports.store'), $this->reportData($municipality, $category, [
                'community_subcategory' => 'potholes',
                'locality_text' => 'Informal Upper Hill settlement',
                'street_name' => 'Rruga e Re',
                'incident_time' => '08:45',
                'category_details' => ['affected_road_users' => 'Pedestrians and cars', 'road_blocked' => '1'],
                'latitude' => '',
                'longitude' => '',
                'location_confirmed' => '',
            ]))
            ->assertRedirect(route('community.reports.create'))
            ->assertSessionHasErrors([
                'latitude' => __('report_moderation.pin_required'),
                'longitude' => __('report_moderation.pin_required'),
                'location_confirmed' => __('report_moderation.pin_required'),
            ]);

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_category_subcategory_mismatch_and_unrelated_details_are_rejected(): void
    {
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'roads-transportation')->firstOrFail();

        $this->actingAs($citizen)
            ->from(route('community.reports.create'))
            ->post(route('community.reports.store'), $this->reportData($municipality, $category, [
                'community_subcategory' => 'streetlights',
                'category_details' => ['waste_type' => 'Construction waste'],
            ]))
            ->assertRedirect(route('community.reports.create'))
            ->assertSessionHasErrors('community_subcategory');

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_citizen_can_report_an_issue_in_a_different_municipality_than_their_home_municipality(): void
    {
        $homeMunicipality = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $incidentMunicipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $citizen = User::factory()->create(['municipality_id' => $homeMunicipality->id]);
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();

        $response = $this->actingAs($citizen)->post(
            route('community.reports.store'),
            $this->reportData($incidentMunicipality, $category),
        );

        $report = PoliceReport::query()->firstOrFail();
        $response->assertRedirect(route('community.reports.show', $report));
        $this->assertSame($incidentMunicipality->id, $report->municipality_id);
        $this->assertSame($incidentMunicipality->name_sq, $report->municipality);
        $this->assertSame($homeMunicipality->id, $citizen->fresh()->municipality_id);
        $this->get(route('community.reports.index'))->assertOk()->assertSee($report->reference);

        app(MunicipalitySeeder::class)->run();

        $this->assertSame($homeMunicipality->id, $citizen->fresh()->municipality_id);
        $this->assertSame($incidentMunicipality->id, $report->fresh()->municipality_id);
        $this->assertSame(38, Municipality::query()->count());
    }

    public function test_incident_municipality_routes_reports_without_changing_citizen_home_across_two_pairs(): void
    {
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $pairs = [
            ['prizren', 'prishtin%', 'Prishtina incident'],
            ['pej%', 'gjilan', 'Gjilan incident'],
            ['South Mitrovica', 'North Mitrovica', 'North Mitrovica incident'],
        ];
        $reports = [];

        foreach ($pairs as [$homeCode, $incidentCode, $title]) {
            $home = Municipality::query()->where(fn ($query) => $query->where('code', 'like', $homeCode)->orWhere('name_en', $homeCode))->firstOrFail();
            $incident = Municipality::query()->where(fn ($query) => $query->where('code', 'like', $incidentCode)->orWhere('name_en', $incidentCode))->firstOrFail();
            $citizen = User::factory()->create(['municipality_id' => $home->id]);
            $citizen->forceFill(['role' => 'citizen'])->save();

            $this->actingAs($citizen)->post(route('community.reports.store'), $this->reportData($incident, $category, [
                'title' => $title,
            ]))->assertRedirect();

            $report = PoliceReport::query()->where('user_id', $citizen->id)->firstOrFail();
            $reports[] = [$report, $home, $incident, $citizen];
            $this->assertSame($home->id, $citizen->fresh()->municipality_id);
            $this->assertSame($incident->id, $report->municipality_id);
            $this->assertNotNull($report->municipalityRecord()->first());
            $this->get(route('community.reports.show', $report))->assertOk();
        }

        foreach ($reports as [$report, $home, $incident]) {
            $homeAdmin = User::factory()->create();
            $homeAdmin->forceFill(['role' => 'municipal_admin', 'municipality_id' => $home->id])->save();
            $incidentStaff = User::factory()->create();
            $incidentStaff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $incident->id])->save();

            $this->actingAs($incidentStaff)->get(route('community.reports.show', $report))->assertOk();
            $this->get(route('community.staff.reports.index'))->assertSee($report->reference);
            $this->actingAs($homeAdmin)->get(route('community.reports.show', $report))->assertForbidden();
            $this->get(route('community.staff.reports.index'))->assertDontSee($report->reference);
        }
    }

    public function test_citizen_community_listings_use_their_municipality_and_ignore_query_overrides(): void
    {
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $prishtina = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $citizen = User::factory()->create(['municipality_id' => $prizren->id]);
        $citizen->forceFill(['role' => 'citizen'])->save();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $local = $this->createCommunityReport($citizen, $prizren, $category, [
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Prizren public issue',
            'public_description' => 'A public issue in the citizen municipality.',
        ]);
        $outside = $this->createCommunityReport($citizen, $prishtina, $category, [
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Prishtina public issue',
            'public_description' => 'A public issue in another municipality.',
        ]);
        $localAnnouncement = MunicipalityAnnouncement::create([
            'municipality_id' => $prizren->id, 'created_by_user_id' => $citizen->id,
            'approved_by_user_id' => $citizen->id, 'title' => 'Prizren published notice',
            'description' => 'Local published information.', 'category' => 'community',
            'published_at' => now(), 'is_published' => true,
        ]);
        MunicipalityAnnouncement::create([
            'municipality_id' => $prishtina->id, 'created_by_user_id' => $citizen->id,
            'approved_by_user_id' => $citizen->id, 'title' => 'Prishtina published notice',
            'description' => 'Outside published information.', 'category' => 'community',
            'published_at' => now(), 'is_published' => true,
        ]);
        MunicipalityAnnouncement::create([
            'municipality_id' => $prizren->id, 'created_by_user_id' => $citizen->id,
            'title' => 'Prizren unpublished notice', 'description' => 'Draft information.',
            'category' => 'community', 'is_published' => false,
        ]);

        $this->actingAs($citizen)
            ->get(route('community.index', ['municipality' => $prishtina->id]))
            ->assertOk()
            ->assertSee($prizren->name_en)
            ->assertSee($local->public_title)
            ->assertDontSee($outside->public_title);

        $this->get(route('community.directory', ['municipality' => $prishtina->id]))
            ->assertOk()
            ->assertSee($local->public_title)
            ->assertDontSee($outside->public_title);
        $this->get(route('community.municipality', $prishtina))->assertNotFound();
        $this->get(route('community.announcements.index', ['municipality' => $prishtina->id]))
            ->assertOk()->assertSee($localAnnouncement->title)
            ->assertDontSee('Prishtina published notice')->assertDontSee('Prizren unpublished notice');
    }

    public function test_citizen_without_municipality_sees_profile_completion_prompt(): void
    {
        $citizen = User::factory()->create();
        $citizen->forceFill(['role' => 'citizen'])->save();

        $this->actingAs($citizen)
            ->get(route('community.index'))
            ->assertOk()
            ->assertSee(__('community.municipality_required'))
            ->assertSee(route('account.complete.edit'));
    }

    public function test_authenticated_community_report_form_renders_location_map_and_private_photo_controls(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('community.reports.create'))
            ->assertOk()
            ->assertSee('data-community-wizard', false)
            ->assertSee('community-report-map', false)
            ->assertSee(__('community.form.map'))
            ->assertSee('OpenStreetMap')
            ->assertSee('name="photos[]"', false)
            ->assertSee('name="latitude"', false)
            ->assertSee('name="longitude"', false);
    }

    public function test_public_community_issue_uses_only_the_approved_public_summary(): void
    {
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $report = $this->createCommunityReport($citizen, $municipality, $category, [
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Public road safety concern',
            'public_description' => 'A reviewed summary that contains no personal information.',
            'public_location_description' => 'Near the central public square',
            'latitude' => 42.6629,
            'longitude' => 21.1655,
        ]);
        $report->updates()->create([
            'description' => 'Private staff note not intended for public display.',
            'is_internal' => true,
            'action' => 'note',
        ]);

        $this->get(route('community.public-report', $report))
            ->assertOk()
            ->assertSee('pc-card--padding-md pc-community-public-summary', false)
            ->assertSee('Public road safety concern')
            ->assertSee('A reviewed summary that contains no personal information.')
            ->assertSee('Near the central public square')
            ->assertSee($category->nameFor(app()->getLocale()))
            ->assertSee(__('community.reports.submitted'))
            ->assertSee(__('community.reports.status'))
            ->assertDontSee('Private report title')
            ->assertDontSee('Private report description')
            ->assertDontSee('Private staff note')
            ->assertDontSee('42.6629')
            ->assertDontSee('21.1655');

        $this->get(route('community.directory'))
            ->assertOk()
            ->assertSee('Public road safety concern')
            ->assertSee($municipality->nameFor(app()->getLocale()))
            ->assertSee($category->nameFor(app()->getLocale()))
            ->assertDontSee('Private report title');
    }

    public function test_invalidated_community_report_cannot_be_opened_from_a_public_link(): void
    {
        $owner = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $report = $this->createCommunityReport($owner, $municipality, $category, [
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Fictional invalid public title',
            'public_description' => 'This fictional report has since been marked invalid.',
            'status' => PoliceReport::COMMUNITY_STATUS_INVALID,
        ]);

        $this->get(route('community.public-report', $report))->assertNotFound();
        $this->get(route('community.directory'))
            ->assertOk()
            ->assertDontSee('Fictional invalid public title');
    }

    public function test_municipal_staff_can_only_manage_reports_from_their_municipality(): void
    {
        $owner = User::factory()->create();
        $pristina = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $peja = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $report = $this->createCommunityReport($owner, $pristina, $category);
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $peja->id])->save();

        $this->actingAs($staff)
            ->get(route('community.reports.show', $report))
            ->assertForbidden();
        $this->get(route('community.staff.reports.index'))
            ->assertOk()
            ->assertDontSee($report->reference);
    }

    public function test_municipal_staff_can_preview_private_images_and_get_a_clear_missing_image_fallback(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $otherMunicipality = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $report = $this->createCommunityReport($owner, $municipality, $category);
        $imagePath = 'community-reports/'.$report->reference.'/photo.jpg';
        UploadedFile::fake()->image('photo.jpg', 120, 80)->storeAs(dirname($imagePath), basename($imagePath), 'local');
        $image = $report->attachments()->create([
            'disk' => 'local', 'path' => $imagePath, 'original_name' => 'photo.jpg',
            'mime_type' => 'image/jpeg', 'size' => Storage::disk('local')->size($imagePath),
        ]);
        $missing = $report->attachments()->create([
            'disk' => 'local', 'path' => 'community-reports/'.$report->reference.'/missing.png',
            'original_name' => 'missing.png', 'mime_type' => 'image/png', 'size' => 100,
        ]);
        $staff = User::factory()->create([
            'role' => 'municipal_staff', 'municipality_id' => $municipality->id,
        ]);
        $unauthorizedStaff = User::factory()->create([
            'role' => 'municipal_staff', 'municipality_id' => $otherMunicipality->id,
        ]);

        $detail = $this->actingAs($staff)->get(route('community.reports.show', $report))->assertOk();
        $detail->assertSee(route('community.reports.attachments.preview', [$report, $image]), false)
            ->assertSee(route('community.reports.attachments.download', [$report, $image]), false)
            ->assertSee('data-report-attachment-fallback', false)
            ->assertSee('data-report-response-form', false)
            ->assertSee(__('language_intelligence.source_language'));

        $this->get(route('community.reports.attachments.preview', [$report, $image]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Content-Disposition', 'inline; filename=photo.jpg')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->get(route('community.reports.attachments.download', [$report, $image]))
            ->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=photo.jpg');
        $this->get(route('community.reports.attachments.preview', [$report, $missing]))->assertNotFound();
        $this->actingAs($unauthorizedStaff)
            ->get(route('community.reports.attachments.preview', [$report, $image]))
            ->assertForbidden();
    }

    public function test_municipal_staff_can_transition_a_scoped_report_and_notify_its_owner(): void
    {
        Notification::fake();
        $owner = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $report = $this->createCommunityReport($owner, $municipality, $category);
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'municipal_staff', 'municipality_id' => $municipality->id])->save();

        $this->actingAs($staff)
            ->patch(route('community.staff.reports.status', $report), [
                'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
                'description' => 'The municipality has received the issue for review.',
                'municipal_department_name' => 'Water and public works',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('police_reports', [
            'id' => $report->id,
            'status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
            'municipal_department_name' => 'Water and public works',
            'municipal_department_id' => null,
        ]);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'action' => 'status',
            'new_status' => PoliceReport::COMMUNITY_STATUS_RECEIVED,
            'is_internal' => false,
        ]);
        $this->assertDatabaseHas('police_report_updates', [
            'police_report_id' => $report->id,
            'action' => 'assignment',
            'description' => 'Assignment updated. Department: Water and public works. Assigned to: —. Referred institution: —.',
            'is_internal' => true,
        ]);
        Notification::assertSentTo($owner, PoliceReportUpdated::class);

        $this->actingAs($owner)->get(route('community.reports.show', $report))
            ->assertOk()
            ->assertSee('The municipality has received the issue for review.')
            ->assertDontSee('Water and public works');
    }

    public function test_police_staff_inbox_never_includes_community_reports(): void
    {
        $owner = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $report = $this->createCommunityReport($owner, $municipality, $category);
        $staff = User::factory()->create();
        $staff->forceFill(['role' => 'police_admin'])->save();

        $this->actingAs($staff)
            ->get(route('police.staff.reports.index'))
            ->assertForbidden();
    }

    public function test_locality_must_belong_to_the_selected_municipality(): void
    {
        $citizen = User::factory()->create();
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $otherMunicipality = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $localityId = $otherMunicipality->localities()->create(['name' => 'Example locality'])->id;

        $this->actingAs($citizen)
            ->from(route('community.reports.create'))
            ->post(route('community.reports.store'), $this->reportData($municipality, $category, [
                'municipality_locality_id' => $localityId,
            ]))
            ->assertRedirect(route('community.reports.create'))
            ->assertSessionHasErrors('municipality_locality_id');

        $this->assertDatabaseCount('police_reports', 0);
    }

    public function test_department_and_routing_management_routes_are_removed(): void
    {
        $pristina = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $administrator = User::factory()->create();
        $administrator->forceFill(['role' => 'municipal_admin', 'municipality_id' => $pristina->id])->save();
        $this->actingAs($administrator)
            ->get('/municipal/admin/community/reference-data')
            ->assertNotFound();
        $this->post('/municipal/admin/community/localities', [
            'municipality_id' => $pristina->id,
            'name' => 'Example neighborhood',
            'type' => 'neighborhood',
        ])->assertNotFound();
        $this->post('/municipal/admin/community/departments', [
            'municipality_id' => $pristina->id,
            'name' => 'Example department',
        ])->assertNotFound();
        $this->post('/municipal/admin/community/routing-rules', [
            'municipality_id' => $pristina->id,
        ])->assertNotFound();
    }

    public function test_manual_assignment_placeholders_are_available_in_all_six_locales(): void
    {
        foreach (SupportedLocale::CODES as $locale) {
            $this->assertNotSame(
                'community_assignment.department_placeholder',
                __('community_assignment.department_placeholder', [], $locale),
            );
            $this->assertNotSame(
                'community_assignment.assignee_placeholder',
                __('community_assignment.assignee_placeholder', [], $locale),
            );
            $this->assertNotSame(
                'community_assignment.assignment_saving',
                __('community_assignment.assignment_saving', [], $locale),
            );
            $this->assertNotSame(
                'community_assignment.assignment_recorded_details',
                __('community_assignment.assignment_recorded_details', [
                    'department' => 'D',
                    'assigned_to' => 'A',
                    'institution' => 'I',
                ], $locale),
            );
        }
    }

    public function test_community_administrators_see_saved_exact_coordinates_for_their_municipality_only(): void
    {
        $owner = User::factory()->create();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $locations = [
            ['prishtin%', '42.6629317', '21.1655432', 'Prishtina public library'],
            ['pej%', '42.6597341', '20.2887214', 'Peja bus station'],
        ];

        foreach ($locations as [$municipalityCode, $latitude, $longitude, $description]) {
            $municipality = Municipality::query()->where('code', 'like', $municipalityCode)->firstOrFail();
            $report = $this->createCommunityReport($owner, $municipality, $category, [
                'latitude' => $latitude,
                'longitude' => $longitude,
                'locality_text' => 'Test neighborhood',
                'street_name' => 'Test street',
                'location_description' => $description,
            ]);
            $administrator = User::factory()->create([
                'role' => 'municipal_admin',
                'municipality_id' => $municipality->id,
            ]);

            $this->actingAs($administrator)->get(route('community.reports.show', $report))
                ->assertOk()
                ->assertSee('data-report-location-map', false)
                ->assertSee('data-latitude="'.$report->latitude.'"', false)
                ->assertSee('data-longitude="'.$report->longitude.'"', false)
                ->assertSee(__('report_location.title'))
                ->assertSee($municipality->nameFor(app()->getLocale()))
                ->assertSee('Test neighborhood')
                ->assertSee('Test street, '.$description);

            $otherMunicipality = $locations[0][0] === $municipalityCode
                ? Municipality::query()->where('code', 'like', 'pej%')->firstOrFail()
                : Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
            $otherAdministrator = User::factory()->create([
                'role' => 'municipal_admin',
                'municipality_id' => $otherMunicipality->id,
            ]);
            $this->actingAs($otherAdministrator)->get(route('community.reports.show', $report))->assertForbidden();

            $this->actingAs($owner)->get(route('community.reports.show', $report))
                ->assertOk()
                ->assertDontSee('data-report-location-map', false);
        }
    }

    public function test_community_admin_location_map_is_not_rendered_for_missing_or_invalid_coordinates(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $owner = User::factory()->create();
        $administrator = User::factory()->create([
            'role' => 'municipal_admin',
            'municipality_id' => $municipality->id,
        ]);
        $reportWithoutCoordinates = $this->createCommunityReport($owner, $municipality, $category);
        $reportWithInvalidCoordinates = $this->createCommunityReport($owner, $municipality, $category, [
            'latitude' => 95,
            'longitude' => 21.1655,
        ]);

        $this->actingAs($administrator)->get(route('community.reports.show', $reportWithoutCoordinates))
            ->assertOk()
            ->assertSee(__('report_location.unavailable'))
            ->assertDontSee('data-report-location-map', false);

        $this->get(route('community.reports.show', $reportWithInvalidCoordinates))
            ->assertOk()
            ->assertSee(__('report_location.invalid'))
            ->assertDontSee('data-report-location-map', false);
    }

    public function test_exact_report_location_labels_are_available_in_all_six_locales(): void
    {
        foreach (SupportedLocale::CODES as $locale) {
            foreach (['title', 'map_label', 'marker', 'zoom_in', 'zoom_out', 'latitude', 'longitude', 'municipality', 'locality', 'address', 'unavailable', 'invalid'] as $key) {
                $this->assertNotSame(
                    'report_location.'.$key,
                    __('report_location.'.$key, ['reference' => 'CM-TEST-000000'], $locale),
                );
            }
        }
    }

    public function test_public_announcement_list_shows_only_currently_published_items(): void
    {
        $municipality = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $creator = User::factory()->create();
        $common = [
            'municipality_id' => $municipality->id,
            'created_by_user_id' => $creator->id,
            'title' => 'Current municipal update',
            'description' => 'Public information published by the municipal team.',
            'category' => 'service',
            'published_at' => now()->subHour(),
            'is_published' => true,
        ];
        MunicipalityAnnouncement::create($common);
        MunicipalityAnnouncement::create(array_replace($common, [
            'title' => 'Draft announcement',
            'published_at' => null,
            'is_published' => false,
        ]));
        MunicipalityAnnouncement::create(array_replace($common, [
            'title' => 'Expired announcement',
            'expires_at' => now()->subMinute(),
        ]));

        $this->get(route('community.announcements.index'))
            ->assertOk()
            ->assertSee('Current municipal update')
            ->assertDontSee('Draft announcement')
            ->assertDontSee('Expired announcement');
    }

    public function test_municipal_admin_can_publish_only_announcements_in_their_municipality(): void
    {
        $pristina = Municipality::query()->where('code', 'like', 'prishtin%')->firstOrFail();
        $peja = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $creator = User::factory()->create();
        $creator->forceFill(['role' => 'municipal_staff', 'municipality_id' => $pristina->id])->save();
        $this->actingAs($creator)
            ->get(route('community.announcements.create'))
            ->assertOk()
            ->assertSee('Create announcement');
        $this->post(route('community.announcements.store'), [
            'municipality_id' => $pristina->id,
            'title' => 'Draft update',
            'description' => 'A municipal draft awaiting authorized publication.',
            'category' => 'service',
        ])->assertRedirect(route('community.announcements.index'));
        $announcement = MunicipalityAnnouncement::query()->where('title', 'Draft update')->firstOrFail();
        $this->assertFalse($announcement->is_published);
        $administrator = User::factory()->create();
        $administrator->forceFill(['role' => 'municipal_admin', 'municipality_id' => $pristina->id])->save();
        $this->actingAs($administrator)
            ->get(route('community.announcements.manage'))
            ->assertOk()
            ->assertSee('Draft update');
        $otherAdministrator = User::factory()->create();
        $otherAdministrator->forceFill(['role' => 'municipal_admin', 'municipality_id' => $peja->id])->save();

        $this->actingAs($administrator)
            ->patch(route('community.announcements.approval', $announcement), ['is_published' => '1'])
            ->assertRedirect();
        $this->assertDatabaseHas('municipality_announcements', [
            'id' => $announcement->id,
            'is_published' => true,
            'approved_by_user_id' => $administrator->id,
        ]);

        $this->actingAs($otherAdministrator)
            ->patch(route('community.announcements.approval', $announcement), ['is_published' => '0'])
            ->assertForbidden();
    }

    private function reportData(Municipality $municipality, CommunityCategory $category, array $overrides = []): array
    {
        $data = array_replace([
            'community_category_id' => $category->id,
            'community_subcategory' => 'damaged_roads',
            'title' => 'Damaged public road near the market',
            'description' => 'A section of the public road is damaged and may need municipal attention.',
            'incident_date' => now()->toDateString(),
            'municipality_id' => $municipality->id,
            'location_description' => 'Close to a public landmark',
            'latitude' => '42.6629',
            'longitude' => '21.1655',
            'location_confirmed' => '1',
            'ai_processing_consent' => '1',
            'confirm_accuracy' => '1',
            'submission_key' => (string) Str::uuid(),
            'duplicate_warning_acknowledged' => '1',
        ], $overrides);
        $citizen = auth()->user();
        $this->assertInstanceOf(User::class, $citizen);
        $data['duplicate_check_token'] = app(DuplicateDetectionService::class)
            ->submissionCheck($data, $citizen, false)['check_token'];

        return $data;
    }

    private function fakeMp4(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            'fictional-community-video.mp4',
            "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom",
        );
    }

    private function createCommunityReport(
        User $owner,
        Municipality $municipality,
        CommunityCategory $category,
        array $attributes = [],
    ): PoliceReport {
        return PoliceReport::create(array_replace([
            'reference' => 'CM-2026-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'user_id' => $owner->id,
            'category' => $category->slug,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'title' => 'Private report title',
            'description' => 'Private report description with full details.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'is_anonymous' => false,
        ], $attributes));
    }
}
