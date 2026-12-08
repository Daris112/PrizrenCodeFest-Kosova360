<?php

namespace Tests\Feature;

use App\Models\CommunityCategory;
use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\User;
use App\Models\VolunteerActivity;
use Database\Seeders\CommunityCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class SmartKosovoTest extends TestCase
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
        app(CommunityCategorySeeder::class)->run();
    }

    public function test_smart_kosovo_page_renders_public_map_sections(): void
    {
        $this->get(route('smart.index'))
            ->assertOk()
            ->assertSee(__('smart_page.page_title'))
            ->assertSee('Public map')
            ->assertSee(__('smart.map_privacy_note'))
            ->assertSee('Approved community issues');
    }

    public function test_smart_kosovo_privacy_note_is_available_in_all_supported_languages(): void
    {
        foreach (['en', 'sq', 'sr', 'bs', 'tr', 'rom-x-kos'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->get(route('smart.index'))
                ->assertOk()
                ->assertSee(__('smart.map_privacy_note', [], $locale));
        }
    }

    public function test_smart_kosovo_data_only_returns_public_records(): void
    {
        $municipality = Municipality::create([
            'code' => 'prishtina',
            'name_sq' => 'Prishtina',
            'name_sr' => 'Приштина',
            'name_en' => 'Prishtina',
            'is_active' => true,
        ]);

        $user = User::factory()->create(['municipality_id' => $municipality->id, 'role' => 'citizen']);
        $otherMunicipality = Municipality::create([
            'code' => 'ferizaj',
            'name_sq' => 'Ferizaj',
            'name_sr' => 'Феризај',
            'name_en' => 'Ferizaj',
            'is_active' => true,
        ]);

        PoliceReport::create([
            'reference' => 'COMM-1001',
            'user_id' => $user->id,
            'category' => 'traffic_related',
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => $municipality->id,
            'title' => 'Broken road',
            'description' => 'A dangerous road issue needs attention.',
            'public_title' => 'Broken road',
            'public_description' => 'A dangerous road issue needs attention.',
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'latitude' => 42.663,
            'longitude' => 21.165,
            'is_public' => true,
            'public_approved_at' => now(),
        ]);

        PoliceReport::create([
            'reference' => 'COMM-1002',
            'user_id' => $user->id,
            'category' => 'other',
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => $municipality->id,
            'title' => 'Private issue',
            'description' => 'This should not be public.',
            'status' => PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'latitude' => 42.664,
            'longitude' => 21.166,
            'is_public' => false,
        ]);

        VolunteerActivity::create([
            'organizer_user_id' => $user->id,
            'municipality_id' => $municipality->id,
            'title' => 'Tree planting',
            'slug' => 'tree-planting',
            'description' => 'A community tree-planting day.',
            'category' => 'environment',
            'location' => 'Prishtina city center',
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(3)->addHours(4),
            'duration_minutes' => 240,
            'max_participants' => 50,
            'required_skills' => 'Outdoor work and teamwork',
            'participation_requirements' => 'Bring gloves and water.',
            'safety_information' => 'Activity must be supervised by a designated organizer.',
            'status' => 'published',
            'approved_at' => now(),
        ]);

        CommunityProjectProposal::create([
            'proposer_user_id' => $user->id,
            'municipality_id' => $municipality->id,
            'title' => 'Community park upgrade',
            'slug' => 'community-park-upgrade',
            'description' => 'A visible local improvement project.',
            'category' => 'community',
            'goals' => 'Improve public green space and community well-being.',
            'expected_benefits' => 'Healthier public spaces and better local pride.',
            'estimated_timeline' => '3 months',
            'status' => 'approved',
        ]);

        MunicipalityAnnouncement::create([
            'municipality_id' => $municipality->id,
            'created_by_user_id' => $user->id,
            'title' => 'Public notice',
            'description' => 'Road works in the city center.',
            'category' => 'maintenance',
            'published_at' => now(),
            'is_published' => true,
        ]);

        PoliceReport::create([
            'reference' => 'POL-1003',
            'user_id' => $user->id,
            'category' => 'other',
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'municipality_id' => $municipality->id,
            'title' => 'Confidential police report',
            'description' => 'Police case details must never enter the community map.',
            'status' => 'submitted',
            'latitude' => 42.665,
            'longitude' => 21.167,
            'is_public' => true,
            'public_approved_at' => now(),
            'public_title' => 'Leaked police title',
            'public_description' => 'Leaked police summary',
        ]);

        PoliceReport::create([
            'reference' => 'COMM-2001',
            'user_id' => $user->id,
            'category' => 'other',
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'municipality_id' => $otherMunicipality->id,
            'title' => 'Other municipality issue',
            'description' => 'Must not leak into citizen default results.',
            'public_title' => 'Other municipality issue',
            'public_description' => 'Public summary in another municipality.',
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'is_public' => true,
            'public_approved_at' => now(),
        ]);

        $response = $this->actingAs($user)->getJson(route('smart.data'))
            ->assertOk()
            ->assertJsonPath('summary.visible_count', 4)
            ->assertJsonFragment(['title' => 'Broken road'])
            ->assertJsonMissing(['title' => 'Private issue'])
            ->assertJsonMissing(['title' => 'Other municipality issue'])
            ->assertJsonMissing(['title' => 'Leaked police title'])
            ->assertJsonMissing(['title' => 'Confidential police report']);

        $publicIssue = collect($response->json('items'))->firstWhere('type', 'community_issue');
        $this->assertSame(42.663, $publicIssue['latitude']);
        $this->assertSame(21.165, $publicIssue['longitude']);
        $this->assertArrayNotHasKey('user_id', $publicIssue);

        $this->get(route('smart.index'))
            ->assertOk()
            ->assertSee('Public notice')
            ->assertDontSee(__('smart_page.no_notices'));
    }

    public function test_public_project_content_is_returned_as_data_for_safe_dom_rendering(): void
    {
        $municipality = Municipality::create([
            'code' => 'prishtina',
            'name_sq' => 'Prishtina',
            'name_sr' => 'Приштина',
            'name_en' => 'Prishtina',
            'is_active' => true,
        ]);
        $user = User::factory()->create(['municipality_id' => $municipality->id]);
        $title = '<img src=x onerror=alert(1)>';

        CommunityProjectProposal::create([
            'proposer_user_id' => $user->id,
            'municipality_id' => $municipality->id,
            'title' => $title,
            'slug' => 'safe-dom-rendering-test',
            'description' => 'A public project description.',
            'category' => 'community',
            'goals' => 'Improve public spaces.',
            'expected_benefits' => 'Safer public spaces.',
            'estimated_timeline' => '3 months',
            'status' => 'approved',
        ]);

        $this->actingAs($user)->getJson(route('smart.data'))
            ->assertOk()
            ->assertJsonFragment(['title' => $title]);
    }

    public function test_smart_page_has_all_selected_panel_translations_in_each_supported_locale(): void
    {
        $user = User::factory()->create(['role' => 'citizen']);
        $keys = [
            'smart_page.selected_information',
            'smart_page.view_public_record',
            'smart_page.original_content',
            'smart_page.cluster_title',
            'smart.nationwide',
            'smart.no_results',
            'smart_categories.project.environment',
            'smart_categories.activity.tree_planting',
            'smart_categories.status.project.in_progress',
            'smart_categories.status.activity.upcoming',
            'community.status.work_scheduled',
        ];

        foreach (['sq', 'sr', 'en', 'bs', 'tr', 'rom-x-kos'] as $locale) {
            $user->forceFill(['preferred_locale' => $locale])->save();

            foreach ($keys as $key) {
                $this->assertTrue(Lang::has($key, $locale), "Missing {$key} in {$locale}.");
                $this->assertNotSame($key, Lang::get($key, [], $locale), "Raw {$key} appears in {$locale}.");
            }

            $this->actingAs($user)->get(route('smart.index'))
                ->assertOk()
                ->assertSee(__('smart_page.selected_information', [], $locale))
                ->assertSee(__('smart_page.no_notices', [], $locale))
                ->assertDontSee('smart_page.view_record')
                ->assertSee('pc-smart-cluster-popup__select', false);
        }
    }

    public function test_smart_map_keeps_identical_public_report_pins_individually_selectable_and_hides_invalid_reports(): void
    {
        $municipality = Municipality::create([
            'code' => 'prizren',
            'name_sq' => 'Prizren',
            'name_sr' => 'Призрен',
            'name_en' => 'Prizren',
            'is_active' => true,
        ]);
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $firstOwner = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $secondOwner = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $viewer = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $first = $this->createPublicCommunityReport($firstOwner, $municipality, $category, 'CM-SMART-SHARED-001');
        $second = $this->createPublicCommunityReport($secondOwner, $municipality, $category, 'CM-SMART-SHARED-002');
        $invalid = $this->createPublicCommunityReport($firstOwner, $municipality, $category, 'CM-SMART-INVALID-001', [
            'status' => PoliceReport::COMMUNITY_STATUS_INVALID,
        ]);

        $response = $this->actingAs($viewer)->getJson(route('smart.data'))
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonMissing(['id' => $invalid->id]);

        $items = collect($response->json('items'))->keyBy('id');
        $this->assertSame(route('community.public-report', $first), $items->get($first->id)['url']);
        $this->assertSame(route('community.public-report', $second), $items->get($second->id)['url']);
        $this->assertSame(42.664, $items->get($first->id)['latitude']);
        $this->assertSame(42.664, $items->get($second->id)['latitude']);
        $this->assertNotSame($items->get($first->id)['url'], $items->get($second->id)['url']);
    }

    public function test_smart_map_returns_localized_report_category_status_and_source_labels(): void
    {
        $municipality = Municipality::create([
            'code' => 'prizren',
            'name_sq' => 'Prizren',
            'name_sr' => 'Призрен',
            'name_en' => 'Prizren',
            'is_active' => true,
        ]);
        $category = CommunityCategory::query()->where('slug', 'damaged-roads')->firstOrFail();
        $user = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $this->createPublicCommunityReport($user, $municipality, $category, 'CM-SMART-LOCALIZED-001', [
            'status' => PoliceReport::COMMUNITY_STATUS_SCHEDULED,
        ]);

        foreach (['sq', 'sr', 'en', 'bs', 'tr', 'rom-x-kos'] as $locale) {
            $user->forceFill(['preferred_locale' => $locale])->save();

            $this->actingAs($user)->getJson(route('smart.data'))
                ->assertOk()
                ->assertJsonPath('items.0.category_label', $category->nameFor($locale))
                ->assertJsonPath('items.0.status_label', __('community.status.work_scheduled', [], $locale))
                ->assertJsonPath('items.0.source_label', __('smart_page.my_community', [], $locale));
        }
    }

    private function createPublicCommunityReport(
        User $owner,
        Municipality $municipality,
        CommunityCategory $category,
        string $reference,
        array $overrides = [],
    ): PoliceReport {
        return PoliceReport::create(array_replace([
            'reference' => $reference,
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'user_id' => $owner->id,
            'category' => $category->slug,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'title' => 'Private fictional report title',
            'description' => 'Private fictional report content for test data only.',
            'public_title' => 'Fictional public road report',
            'public_description' => 'A fictional public summary for map testing.',
            'public_location_description' => 'Near a public landmark',
            'status' => PoliceReport::COMMUNITY_STATUS_SCHEDULED,
            'latitude' => 42.66371,
            'longitude' => 20.71971,
            'is_public' => true,
            'public_approved_at' => now(),
            'is_anonymous' => false,
        ], $overrides));
    }
}
