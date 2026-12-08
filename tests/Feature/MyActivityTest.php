<?php

namespace Tests\Feature;

use App\Models\CommunityCategory;
use App\Models\CommunityProjectProposal;
use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use Database\Seeders\CommunityReferenceSeeder;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MyActivityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(MunicipalitySeeder::class);
        $this->seed(CommunityReferenceSeeder::class);
    }

    public function test_citizen_login_and_registration_land_on_the_public_homepage(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $this->post(route('login.store'), ['email' => $citizen->email, 'password' => 'password'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($citizen);

        $this->get(route('home'))->assertOk()->assertSee(__('home.meta_description'));
    }

    public function test_my_activity_lists_only_the_authenticated_users_submissions(): void
    {
        $owner = User::factory()->create(['role' => 'citizen']);
        $other = User::factory()->create(['role' => 'citizen']);
        $ownPolice = $this->report($owner, PoliceReport::REPORT_TYPE_POLICE, 'PC-OWN-0000001');
        $otherPolice = $this->report($other, PoliceReport::REPORT_TYPE_POLICE, 'PC-OTHER-00001');
        $ownCommunity = $this->report($owner, PoliceReport::REPORT_TYPE_COMMUNITY, 'CM-OWN-0000001');
        $otherCommunity = $this->report($other, PoliceReport::REPORT_TYPE_COMMUNITY, 'CM-OTHER-00001');
        $ownProject = $this->project($owner, 'my-private-project');
        $otherProject = $this->project($other, 'other-private-project');

        $this->actingAs($owner)->get(route('activity.index'))
            ->assertOk()
            ->assertSee($ownPolice->reference)
            ->assertSee($ownCommunity->reference)
            ->assertSee($ownProject->title)
            ->assertDontSee($otherPolice->reference)
            ->assertDontSee($otherCommunity->reference)
            ->assertDontSee($otherProject->title);

        $this->actingAs($other)->get(route('police.reports.show', $ownPolice->reference))->assertForbidden();
        $this->actingAs($other)->get(route('community.reports.show', $ownCommunity->reference))->assertForbidden();
        $this->actingAs($other)->get(route('projects.show', $ownProject))->assertNotFound();
    }

    public function test_citizen_homepage_content_and_community_reports_are_limited_to_assigned_municipality(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $otherMunicipality = Municipality::query()->where('name_en', 'like', 'Prisht%')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $category = CommunityCategory::query()->firstOrFail();
        $local = $this->publicCommunityReport($citizen, $municipality, $category, 'Public local issue');
        $remote = $this->publicCommunityReport($citizen, $otherMunicipality, $category, 'Public remote issue');

        $this->actingAs($citizen)->get(route('community.directory'))
            ->assertOk()->assertSee($local->public_title)->assertDontSee($remote->public_title);
        $this->actingAs($citizen)->get(route('community.public-report', $remote->reference))->assertOk();
        $this->actingAs($citizen)->get(route('home'))->assertOk()->assertSee($municipality->name_en);
    }

    public function test_smart_kosovo_data_requires_authentication_and_includes_public_issues_across_municipalities(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $otherMunicipality = Municipality::query()->where('name_en', 'like', 'Prisht%')->firstOrFail();
        $citizen = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);
        $category = CommunityCategory::query()->firstOrFail();
        $this->publicCommunityReport($citizen, $municipality, $category, 'Prizren public issue');
        $this->publicCommunityReport($citizen, $otherMunicipality, $category, 'Infrastructure concern', 'CM-OTHER-0000001');

        $this->getJson(route('smart.data'))->assertUnauthorized();
        $this->actingAs($citizen)->getJson(route('smart.data'))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Prizren public issue'])
            ->assertJsonFragment(['title' => 'Infrastructure concern'])
            ->assertJsonMissing(['title' => 'Private report description']);

        $this->actingAs($citizen)->getJson(route('smart.data', [
            'municipality' => $otherMunicipality->id,
            'category' => $category->id,
            'layer' => 'community_issue',
        ]))->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.title', 'Infrastructure concern');

        $this->actingAs($citizen)->getJson(route('smart.data', ['q' => 'Prisht']))
            ->assertOk()->assertJsonFragment(['title' => 'Infrastructure concern']);
    }

    public function test_account_password_management_sends_a_secure_reset_link_to_the_signed_in_users_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => 'citizen']);

        $this->actingAs($user)->from(route('activity.index'))->post(route('activity.password-reset'))
            ->assertRedirect(route('activity.index'))
            ->assertSessionHas('success');

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_citizen_can_update_basic_account_details_but_cannot_change_role_or_municipality(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $user = User::factory()->create(['role' => 'citizen', 'municipality_id' => $municipality->id]);

        $this->actingAs($user)->from(route('activity.index'))->put(route('activity.account.update'), [
            'name' => 'Updated Citizen',
            'email' => 'updated-citizen@example.test',
            'current_password' => 'password',
            'role' => 'super_admin',
            'municipality_id' => 999,
        ])->assertRedirect(route('activity.index'));

        $this->assertSame('Updated Citizen', $user->fresh()->name);
        $this->assertSame('updated-citizen@example.test', $user->fresh()->email);
        $this->assertSame('citizen', $user->fresh()->role);
        $this->assertSame($municipality->id, $user->fresh()->municipality_id);
    }

    private function report(User $owner, string $type, string $reference): PoliceReport
    {
        return PoliceReport::create([
            'reference' => $reference,
            'report_type' => $type,
            'user_id' => $owner->id,
            'category' => $type === PoliceReport::REPORT_TYPE_POLICE ? 'theft' : 'community',
            'title' => 'Private report description',
            'description' => 'Private information.',
            'status' => $type === PoliceReport::REPORT_TYPE_POLICE ? PoliceReport::STATUS_SUBMITTED : PoliceReport::COMMUNITY_STATUS_SUBMITTED,
            'is_anonymous' => false,
        ]);
    }

    private function project(User $owner, string $slug): CommunityProjectProposal
    {
        return CommunityProjectProposal::create([
            'proposer_user_id' => $owner->id,
            'municipality_id' => Municipality::query()->where('code', 'prizren')->value('id'),
            'title' => $slug,
            'slug' => $slug,
            'description' => 'A private project suggestion.',
            'category' => 'community',
            'goals' => 'Improve local services.',
            'expected_benefits' => 'A better community.',
            'estimated_timeline' => 'Two months',
            'status' => 'submitted',
        ]);
    }

    private function publicCommunityReport(User $owner, Municipality $municipality, CommunityCategory $category, string $title, ?string $reference = null): PoliceReport
    {
        return PoliceReport::create([
            'reference' => $reference ?? 'CM-'.strtoupper(fake()->unique()->bothify('????????????')),
            'report_type' => PoliceReport::REPORT_TYPE_COMMUNITY,
            'user_id' => $owner->id,
            'municipality_id' => $municipality->id,
            'community_category_id' => $category->id,
            'category' => $category->slug,
            'title' => 'Private report title',
            'description' => 'Private report description',
            'public_title' => $title,
            'public_description' => 'Safe public description',
            'public_location_description' => 'Public place',
            'status' => PoliceReport::COMMUNITY_STATUS_IN_PROGRESS,
            'latitude' => 42.22642,
            'longitude' => 20.71971,
            'is_public' => true,
            'public_approved_at' => now(),
        ]);
    }
}
