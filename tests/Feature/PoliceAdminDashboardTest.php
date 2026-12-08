<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PoliceAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
    }

    public function test_police_admin_dashboard_and_report_queue_are_limited_to_assigned_municipality(): void
    {
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $peja = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();
        $administrator = $this->user('police_admin', $prizren);
        $localReport = $this->report($prizren, 'Prizren private report');
        $legacyReport = $this->report(null, 'Legacy Prizren private report', 'prizren');
        $foreignReport = $this->report($peja, 'Peja private report');
        $communityReport = $this->report($prizren, 'Community private report', 'Prizren', 'community');

        $this->withSession(['locale' => 'rom-x-kos'])->actingAs($administrator)->get(route('police.admin.dashboard'))
            ->assertOk()
            ->assertSee('Administracija e Policijaki')
            ->assertSee('Raportura po kategorija')
            ->assertSee($localReport->reference)->assertSee($legacyReport->reference)
            ->assertDontSee($foreignReport->reference)->assertDontSee($communityReport->reference);
        $this->get(route('police.staff.reports.index'))
            ->assertOk()->assertSee($localReport->reference)->assertSee($legacyReport->reference)
            ->assertDontSee($foreignReport->reference)->assertDontSee($communityReport->reference);
        $this->get(route('police.reports.show', $foreignReport))->assertForbidden();
        $this->get(route('police.reports.show', $communityReport))->assertNotFound();
        $this->get(route('municipal.dashboard'))->assertForbidden();
    }

    public function test_community_admin_cannot_access_police_administration_or_police_reports(): void
    {
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $administrator = $this->user('municipal_admin', $prizren);
        $report = $this->report($prizren, 'Police private report');

        $this->actingAs($administrator)->get(route('police.admin.dashboard'))->assertForbidden();
        $this->get(route('police.staff.reports.index'))->assertForbidden();
        $this->get(route('police.reports.show', $report))->assertForbidden();
        $this->get(route('police.reports.attachments.download', [$report, $report->attachments()->create([
            'disk' => 'local', 'path' => 'private/police.jpg', 'original_name' => 'police.jpg',
            'mime_type' => 'image/jpeg', 'size' => 10,
        ])]))->assertForbidden();
    }

    public function test_administrator_dashboards_show_only_role_commands_and_keep_the_public_site_session(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $administrators = [
            ['user' => $this->user('super_admin', $municipality), 'route' => 'super-admin.dashboard', 'locale' => 'en', 'label' => 'View Public Site'],
            ['user' => $this->user('municipal_admin', $municipality), 'route' => 'municipal.dashboard', 'locale' => 'sq', 'label' => 'Shiko faqen publike'],
            ['user' => $this->user('police_admin', $municipality), 'route' => 'police.admin.dashboard', 'locale' => 'sr', 'label' => 'Погледајте јавни сајт'],
        ];

        foreach ($administrators as $administrator) {
            $administrator['user']->forceFill(['preferred_locale' => $administrator['locale']])->save();

            $dashboard = $this->actingAs($administrator['user'])->get(route($administrator['route']));

            $dashboard->assertOk()
                ->assertSee($administrator['label'])
                ->assertSee(route('logout'))
                ->assertSeeHtml('aria-controls="pc-dashboard-sidebar"')
                ->assertDontSeeHtml('href="'.route('search.index').'"')
                ->assertDontSeeHtml('href="'.route('notifications.index').'"')
                ->assertDontSeeHtml('href="'.route('police.index').'"')
                ->assertDontSeeHtml('href="'.route('community.index').'"')
                ->assertDontSeeHtml('href="'.route('volunteering.index').'"')
                ->assertDontSeeHtml('href="'.route('smart.index').'"')
                ->assertDontSeeHtml('href="/about-us"');

            $this->assertSame(1, substr_count($dashboard->getContent(), 'href="'.route('home').'"'));

            if ($administrator['route'] === 'super-admin.dashboard') {
                $dashboard->assertSee(route('super-admin.users'))
                    ->assertSee(route('super-admin.administrators'))
                    ->assertDontSeeHtml('href="'.route('municipal.dashboard').'"')
                    ->assertDontSeeHtml('href="'.route('police.staff.reports.index').'"');
            } elseif ($administrator['route'] === 'municipal.dashboard') {
                $dashboard->assertSee(route('community.staff.reports.index'))
                    ->assertSee(route('projects.review.queue'))
                    ->assertDontSeeHtml('href="'.route('community.municipality', $municipality->code).'"')
                    ->assertDontSeeHtml('href="'.route('super-admin.users').'"')
                    ->assertDontSeeHtml('href="'.route('police.staff.reports.index').'"');
            } else {
                $dashboard->assertSee(route('police.staff.reports.index'))
                    ->assertDontSeeHtml('href="'.route('community.staff.reports.index').'"')
                    ->assertDontSeeHtml('href="'.route('super-admin.users').'"');
            }

            $this->get(route('home'))
                ->assertOk()
                ->assertSee($administrator['user']->name)
                ->assertSee(route($administrator['route']));
            $this->assertAuthenticatedAs($administrator['user']);
        }
    }

    public function test_inactive_police_admin_cannot_access_administration_pages(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $administrator = $this->user('police_admin', $municipality);
        $administrator->forceFill(['is_active' => false])->save();

        $this->actingAs($administrator)->get(route('police.admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    private function user(string $role, Municipality $municipality): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'municipality_id' => $municipality->id])->save();

        return $user;
    }

    private function report(?Municipality $municipality, string $title, ?string $legacyMunicipality = null, string $type = 'police'): PoliceReport
    {
        return PoliceReport::create([
            'reference' => strtoupper($type).'-'.uniqid(),
            'report_type' => $type,
            'category' => 'other',
            'title' => $title,
            'description' => 'Private report description.',
            'municipality' => $legacyMunicipality ?? $municipality?->name_en,
            'municipality_id' => $municipality?->id,
            'status' => 'submitted',
            'is_anonymous' => false,
        ]);
    }
}
