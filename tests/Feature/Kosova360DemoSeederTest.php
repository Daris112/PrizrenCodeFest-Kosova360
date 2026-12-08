<?php

namespace Tests\Feature;

use App\Models\CivicReward;
use App\Models\CivicRewardRedemption;
use App\Models\CivicRewardTransaction;
use App\Models\CommunityCampaign;
use App\Models\CommunityProjectProposal;
use App\Models\ContentTranslation;
use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\PoliceReport;
use App\Models\PoliceReportAttachment;
use App\Models\ProjectProgressUpdate;
use App\Models\ProjectStatusHistory;
use App\Models\User;
use App\Models\VolunteerActivity;
use App\Models\VolunteerActivityUpdate;
use App\Models\VolunteerRegistration;
use App\Services\CivicRewardsService;
use Database\Seeders\CommunityCategorySeeder;
use Database\Seeders\Kosova360DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Kosova360DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_prizren_demo_content_idempotently_and_keeps_police_reports_private(): void
    {
        Storage::fake('local');
        $municipality = Municipality::query()->create([
            'code' => 'prizren',
            'slug' => 'prizren',
            'name_sq' => 'Prizren',
            'name_sr' => 'Prizren',
            'name_en' => 'Prizren',
            'is_active' => true,
        ]);
        $otherMunicipality = Municipality::query()->create([
            'code' => 'other-demo-test',
            'slug' => 'other-demo-test',
            'name_sq' => 'Other',
            'name_sr' => 'Other',
            'name_en' => 'Other',
            'is_active' => true,
        ]);
        $municipalAdmin = User::factory()->create(['role' => 'municipal_admin', 'municipality_id' => $municipality->id]);
        User::factory()->create(['role' => 'police_admin', 'municipality_id' => $municipality->id]);
        $existingReport = PoliceReport::query()->create([
            'reference' => 'KEEP-EXISTING-01',
            'report_type' => PoliceReport::REPORT_TYPE_POLICE,
            'category' => 'other',
            'title' => 'Existing report outside Prizren',
            'description' => 'Existing content that the demo seeder must leave unchanged.',
            'municipality' => 'Other',
            'municipality_id' => $otherMunicipality->id,
            'status' => PoliceReport::STATUS_SUBMITTED,
        ]);
        $existingReward = CivicReward::query()->create([
            'name' => 'Existing unrelated reward',
            'description' => 'Existing reward content must remain unchanged.',
            'icon' => 'gift',
            'points_required' => 5,
            'municipality_id' => $otherMunicipality->id,
            'is_active' => false,
        ]);
        (new CommunityCategorySeeder)->run();

        app(Kosova360DemoSeeder::class)->run();
        app(Kosova360DemoSeeder::class)->run();

        $citizen = User::query()->where('email', 'citizen.demo@kosova360.test')->firstOrFail();
        $this->assertSame('citizen', $citizen->role);
        $this->assertSame($municipality->id, $citizen->municipality_id);
        $this->assertSame(2, PoliceReport::query()->where('report_type', 'police')->where('municipality_id', $municipality->id)->count());
        $this->assertSame(2, PoliceReport::query()->where('report_type', 'community')->where('municipality_id', $municipality->id)->count());
        $this->assertSame(2, CommunityProjectProposal::query()->count());
        $this->assertSame(2, VolunteerActivity::query()->count());
        $this->assertSame(2, CommunityCampaign::query()->count());
        $this->assertSame(2, MunicipalityAnnouncement::query()->count());
        $this->assertSame(2, ProjectProgressUpdate::query()->count());
        $this->assertSame(2, VolunteerActivityUpdate::query()->count());
        $this->assertSame(2, VolunteerRegistration::query()->count());
        $this->assertSame(4, PoliceReportAttachment::query()->count());
        $this->assertSame(8, DB::table('police_report_updates')->count());
        $this->assertSame(3, ProjectStatusHistory::query()->count());
        $this->assertSame(2, DB::table('campaign_activities')->count());
        $this->assertSame(1, CivicReward::query()->where('municipality_id', $municipality->id)->count());
        $this->assertSame(18, ContentTranslation::query()->count());
        $this->assertSame(1, CivicRewardRedemption::query()->count());
        $this->assertSame(3, CivicRewardTransaction::query()->count());
        $this->assertSame('Existing content that the demo seeder must leave unchanged.', $existingReport->fresh()->description);
        $this->assertSame('Existing reward content must remain unchanged.', $existingReward->fresh()->description);
        $this->assertFalse($existingReward->fresh()->is_active);

        $this->assertSame(65, app(CivicRewardsService::class)->balance($citizen));
        $this->assertSame('pending', CivicRewardRedemption::query()->firstOrFail()->status);
        $this->assertSame($municipality->id, CivicRewardRedemption::query()->firstOrFail()->municipality_id);

        $this->assertSame(4, PoliceReport::query()->where('municipality_id', $municipality->id)->count());
        $this->assertSame(2, PoliceReport::query()->where('report_type', 'community')->where('municipality_id', $municipality->id)->count());
        $this->assertSame(2, CommunityProjectProposal::query()->where('municipality_id', $municipality->id)->count());
        $this->assertSame(2, VolunteerActivity::query()->where('municipality_id', $municipality->id)->count());
        $this->assertSame(2, CommunityCampaign::query()->where('municipality_id', $municipality->id)->count());
        $this->assertSame(2, MunicipalityAnnouncement::query()->where('municipality_id', $municipality->id)->count());

        $this->assertSame(2, PoliceReport::query()->where('report_type', 'community')->where('is_public', true)->count());
        $this->assertSame(0, PoliceReport::query()->where('report_type', 'police')->where('is_public', true)->count());
        $this->assertSame(2, PoliceReport::query()->where('report_type', 'police')->where('user_id', $citizen->id)->count());
        $this->assertSame(1, PoliceReport::query()->where('reference', 'DEMO-PZ-POLICE-01')->where('status', PoliceReport::STATUS_UNDER_REVIEW)->count());
        $this->assertSame(1, PoliceReport::query()->where('reference', 'DEMO-PZ-COMMUNITY-01')->where('status', PoliceReport::COMMUNITY_STATUS_SUBMITTED)->count());
        $this->assertSame(1, PoliceReport::query()->where('reference', 'DEMO-PZ-COMMUNITY-02')->where('status', PoliceReport::COMMUNITY_STATUS_RESOLVED)->count());

        foreach (['sq', 'sr', 'en', 'bs', 'tr', 'rom-x-kos'] as $locale) {
            $this->assertSame(3, ContentTranslation::query()->where('target_locale', $locale)->count());
        }
        $this->assertSame(3, ContentTranslation::query()->where('target_locale', 'en')->where('status', 'approved')->count());
        $this->assertSame(15, ContentTranslation::query()->where('status', 'needs_review')->count());
        $this->assertSame(2, PoliceReport::query()->whereNotNull('community_category_id')->distinct('community_category_id')->count('community_category_id'));
        $this->assertSame($municipalAdmin->id, CommunityCampaign::query()->firstOrFail()->organizer_user_id);

        foreach ([
            'police-equipment.png', 'police-crossing.png', 'community-waste.png', 'community-light.png',
            'project-green-loop.png', 'project-sports-court.png', 'activity-cleanup.png', 'activity-tree-planting.png',
            'campaign-clean-prizren.png', 'campaign-safer-walkways.png', 'reward-transit.png',
        ] as $path) {
            Storage::disk('local')->assertExists('kosova360-demo/'.$path);
        }

        $this->actingAs($citizen)->get(route('community.map.index'))->assertOk();
        $this->getJson(route('community.map.data'))
            ->assertOk()
            ->assertJsonCount(2, 'items')
            ->assertJsonFragment(['title' => 'DEMO — Fictional waste collection concern near Bazhdarhane']);
        $this->get(route('community.public-report', 'DEMO-PZ-POLICE-01'))->assertNotFound();
        $this->get(route('volunteering.activities'))->assertOk()->assertSee('Fictional City Park litter-pick morning');
        $this->get(route('volunteering.campaigns'))->assertOk()->assertSee('Fictional Keep Prizren Clean');
        $this->get(route('projects.index'))->assertOk()->assertSee('Fictional Green Loop rest area for Parku i Qytetit');
        $this->get(route('community.announcements.index'))->assertOk()->assertSee('[DEMO-K360-PZ-ANN-01]');
        $this->get(route('community.public-report', 'DEMO-PZ-COMMUNITY-01'))->assertOk()
            ->assertSee('Fictional waste collection concern near Bazhdarhane');

        $activity = VolunteerActivity::query()->where('slug', 'demo-prizren-activity-01')->firstOrFail();
        $campaign = CommunityCampaign::query()->where('slug', 'demo-prizren-campaign-01')->firstOrFail();
        $project = CommunityProjectProposal::query()->where('slug', 'demo-prizren-project-01')->firstOrFail();
        $this->get(route('volunteering.activities.cover', $activity))->assertOk();
        $this->get(route('volunteering.campaigns.cover', $campaign))->assertOk();
        $this->get(route('projects.photo', $project))->assertOk();

        $this->actingAs($citizen)->get(route('civic-rewards.impact'))->assertOk()
            ->assertSee('Free Public Transport')
            ->assertSee('60');
        foreach ([
            'sq' => 'Transport publik falas',
            'sr' => 'Besplatan javni prevoz',
            'bs' => 'Besplatan javni prijevoz',
            'tr' => 'Ücretsiz toplu taşıma',
            'rom-x-kos' => 'Transporto publiko gratis',
        ] as $locale => $localizedName) {
            $citizen->forceFill(['preferred_locale' => $locale])->save();
            $this->get(route('civic-rewards.impact'))->assertOk()
                ->assertSee($localizedName)
                ->assertSee('Demo translations are drafts pending review by a fluent speaker.');
        }
    }
}
