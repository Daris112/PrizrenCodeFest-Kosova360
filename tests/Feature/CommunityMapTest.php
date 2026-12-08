<?php

namespace Tests\Feature;

use App\Models\CommunityCategory;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use Database\Seeders\CommunityReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app(CommunityReferenceSeeder::class)->run();
    }

    public function test_assigned_citizen_receives_only_approved_issues_from_their_municipality_and_ignores_requested_municipality(): void
    {
        [$prizren, $other] = $this->municipalities();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $prizren->id]);
        $category = $this->category('damaged-roads');
        $local = $this->communityReport($citizen, $prizren, $category, ['latitude' => 42.22642, 'longitude' => 20.71971]);
        $this->communityReport($citizen, $other, $category, ['reference' => 'CM-OTHER-000001']);

        $response = $this->actingAs($citizen)->getJson(route('community.map.data', ['municipality_id' => $other->id]))
            ->assertOk()
            ->assertJsonPath('municipality', $prizren->name_en)
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $local->id)
            ->assertJsonMissing(['title' => 'Prishtina issue']);

        $this->assertSame(42.22642, $response->json('items.0.latitude'));
        $this->assertSame(20.71971, $response->json('items.0.longitude'));
        $this->assertArrayNotHasKey('reference', $response->json('items.0'));
        $this->assertArrayNotHasKey('user_id', $response->json('items.0'));
    }

    public function test_guest_cannot_open_private_map_or_retrieve_its_map_data(): void
    {
        $this->get(route('community.map.index'))->assertRedirect(route('login'));
        $this->getJson(route('community.map.data'))->assertUnauthorized();
    }

    public function test_police_private_and_unpublished_records_never_appear_on_community_map(): void
    {
        [$municipality] = $this->municipalities();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $category = $this->category('damaged-roads');
        $this->communityReport($citizen, $municipality, $category);
        $this->communityReport($citizen, $municipality, $category, [
            'reference' => 'CM-PRIVATE-00001', 'is_public' => false, 'public_approved_at' => null,
            'public_title' => null, 'public_description' => null,
        ]);
        $this->communityReport($citizen, $municipality, $category, [
            'reference' => 'CM-DRAFT-000001', 'public_approved_at' => null,
        ]);
        $this->communityReport($citizen, $municipality, $category, [
            'reference' => 'PL-PRIVATE-000001', 'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'public_title' => 'Police information', 'public_description' => 'Private police report.',
        ]);

        $this->actingAs($citizen)->getJson(route('community.map.data'))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonMissing(['title' => 'Police information']);
    }

    public function test_reports_without_valid_coordinates_do_not_create_markers(): void
    {
        [$municipality] = $this->municipalities();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $category = $this->category('damaged-roads');
        $this->communityReport($citizen, $municipality, $category, ['latitude' => null, 'longitude' => null]);
        $this->communityReport($citizen, $municipality, $category, [
            'reference' => 'CM-INVALID-00001', 'latitude' => 95, 'longitude' => 20,
        ]);

        $this->actingAs($citizen)->getJson(route('community.map.data'))->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_unassigned_user_cannot_retrieve_map_data_and_sees_assignment_help(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => null]);

        $this->actingAs($citizen)->get(route('community.map.index'))
            ->assertOk()
            ->assertSee(__('community.map.assignment_required'))
            ->assertDontSee('community-problem-map', false);
        $this->getJson(route('community.map.data'))->assertForbidden();
    }

    public function test_municipal_staff_are_locked_to_their_assigned_municipality(): void
    {
        [$prizren, $other] = $this->municipalities();
        $staff = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $prizren->id]);
        $category = $this->category('damaged-roads');
        $local = $this->communityReport($staff, $prizren, $category, ['latitude' => 42.22642, 'longitude' => 20.71971]);
        $this->communityReport($staff, $other, $category, ['reference' => 'CM-OTHER-000002']);

        $response = $this->actingAs($staff)->getJson(route('community.map.data', ['municipality_id' => $other->id]))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $local->id);

        $this->assertSame(42.22642, $response->json('items.0.latitude'));
        $this->assertSame(20.71971, $response->json('items.0.longitude'));
    }

    public function test_submitter_can_see_their_saved_coordinate_while_other_citizens_see_approximate_pin(): void
    {
        [$municipality] = $this->municipalities();
        $submitter = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $neighbor = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $report = $this->communityReport($submitter, $municipality, $this->category('damaged-roads'), [
            'latitude' => 42.66371, 'longitude' => 21.16582,
        ]);

        $this->actingAs($submitter)->getJson(route('community.map.data'))
            ->assertJsonPath('items.0.latitude', 42.66371)
            ->assertJsonPath('items.0.longitude', 21.16582);

        $this->actingAs($neighbor)->getJson(route('community.map.data'))
            ->assertJsonPath('items.0.latitude', 42.664)
            ->assertJsonPath('items.0.longitude', 21.166)
            ->assertJsonMissing(['reference' => $report->reference]);
    }

    public function test_category_filter_returns_only_approved_matching_community_issues(): void
    {
        [$municipality] = $this->municipalities();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $road = $this->communityReport($citizen, $municipality, $this->category('damaged-roads'));
        $water = $this->communityReport($citizen, $municipality, $this->category('water-supply'), ['reference' => 'CM-WATER-000001']);

        $this->actingAs($citizen)->getJson(route('community.map.data', ['category' => $this->category('water-supply')->id]))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $water->id)
            ->assertJsonMissing(['id' => $road->id]);
    }

    public function test_super_admin_must_select_an_active_municipality_and_never_receives_police_reports(): void
    {
        [$municipality] = $this->municipalities();
        $admin = User::factory()->create(['role' => 'super_admin', 'municipality_id' => null]);
        $category = $this->category('damaged-roads');
        $community = $this->communityReport($admin, $municipality, $category);
        $this->communityReport($admin, $municipality, $category, [
            'reference' => 'PL-SUPER-000001', 'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'public_title' => 'Police title should never appear', 'public_description' => 'Police details.',
        ]);

        $this->actingAs($admin)->getJson(route('community.map.data'))->assertForbidden();
        $this->getJson(route('community.map.data', ['municipality_id' => $municipality->id]))
            ->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $community->id)
            ->assertJsonMissing(['title' => 'Police title should never appear']);
    }

    public function test_map_page_uses_assigned_municipality_center_and_authenticated_data_endpoint(): void
    {
        [$municipality] = $this->municipalities();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);

        $this->actingAs($citizen)->get(route('community.map.index'))
            ->assertOk()
            ->assertSee(__('community.map.title'))
            ->assertSee($municipality->name_en)
            ->assertSee(route('community.map.data'), false)
            ->assertSee('data-center-lat="42.226"', false);
    }

    public function test_map_center_configuration_covers_all_seeded_municipalities_with_valid_coordinates(): void
    {
        $centers = config('municipality-map-centers');

        $this->assertCount(38, Municipality::query()->active()->get());
        foreach (Municipality::query()->active()->get() as $municipality) {
            $this->assertArrayHasKey($municipality->code, $centers, $municipality->code.' has no configured map center.');
            $this->assertGreaterThanOrEqual(-90, $centers[$municipality->code][0]);
            $this->assertLessThanOrEqual(90, $centers[$municipality->code][0]);
            $this->assertGreaterThanOrEqual(-180, $centers[$municipality->code][1]);
            $this->assertLessThanOrEqual(180, $centers[$municipality->code][1]);
        }
    }

    public function test_smart_kosovo_map_uses_the_approved_report_coordinates(): void
    {
        [$municipality] = $this->municipalities();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $this->communityReport($citizen, $municipality, $this->category('damaged-roads'));

        $response = $this->actingAs($citizen)->getJson(route('smart.data'))
            ->assertOk()
            ->assertJsonPath('items.0.latitude', 42.66371)
            ->assertJsonPath('items.0.longitude', 21.16582);

        $this->assertArrayNotHasKey('user_id', $response->json('items.0'));
    }

    /** @return array{Municipality, Municipality} */
    private function municipalities(): array
    {
        return [
            Municipality::query()->where('code', 'prizren')->firstOrFail(),
            Municipality::query()->where('code', 'prishtinë')->firstOrFail(),
        ];
    }

    private function category(string $slug): CommunityCategory
    {
        return CommunityCategory::query()->where('slug', $slug)->firstOrFail();
    }

    private function communityReport(User $owner, Municipality $municipality, CommunityCategory $category, array $overrides = []): PoliceReport
    {
        return PoliceReport::create(array_replace([
            'reference' => 'CM-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'user_id' => $owner->id,
            'category' => $category->slug,
            'community_category_id' => $category->id,
            'municipality_id' => $municipality->id,
            'municipality' => $municipality->name_en,
            'title' => 'Private report title',
            'description' => 'Private report description that is never sent to the map response.',
            'public_title' => 'Damaged road by the market',
            'public_description' => 'A public safe summary of the damaged road.',
            'public_location_description' => 'Near a public landmark',
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'latitude' => 42.66371,
            'longitude' => 21.16582,
            'is_public' => true,
            'public_approved_at' => now(),
            'is_anonymous' => false,
        ], $overrides));
    }
}
