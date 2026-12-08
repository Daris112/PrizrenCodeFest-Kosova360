<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SuperAdminControlCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
    }

    public function test_super_admin_dashboard_shows_aggregate_counts_and_never_loads_report_details(): void
    {
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $admin = $this->user('super_admin');
        $citizen = $this->user('citizen', $prizren);
        $community = $this->report($citizen, $prizren, PoliceReport::REPORT_TYPE_COMMUNITY, 'secret community report title');
        $police = $this->report($citizen, $prizren, PoliceReport::REPORT_TYPE_POLICE, 'secret police report title');

        $this->actingAs($admin)->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('All 38 municipalities')
            ->assertSee('2')
            ->assertDontSee($community->reference)
            ->assertDontSee($community->title)
            ->assertDontSee($police->reference)
            ->assertDontSee($police->title)
            ->assertDontSee('latitude')
            ->assertDontSee('longitude');
        $this->getJson(route('smart.data'))
            ->assertOk()
            ->assertJsonMissing(['title' => 'secret community report title'])
            ->assertJsonMissing(['id' => $community->id]);
        $this->get(route('super-admin.users'))->assertOk()->assertSee($citizen->email);

        $this->assertDatabaseHas('police_reports', ['id' => $community->id, 'municipality_id' => $prizren->id]);
    }

    public function test_super_admin_cannot_open_any_individual_police_or_community_report_or_attachment(): void
    {
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $admin = $this->user('super_admin');
        $community = $this->report($admin, $prizren, PoliceReport::REPORT_TYPE_COMMUNITY, 'Private community report');
        $police = $this->report($admin, $prizren, PoliceReport::REPORT_TYPE_POLICE, 'Private police report');
        $attachment = $community->attachments()->create([
            'disk' => 'local', 'path' => 'private/demo.jpg', 'original_name' => 'demo.jpg',
            'mime_type' => 'image/jpeg', 'size' => 10,
        ]);

        $this->actingAs($admin)
            ->get(route('community.reports.show', $community))->assertForbidden();
        $this->get(route('community.public-report', $community))->assertForbidden();
        $this->get(route('community.reports.attachments.download', [$community, $attachment]))->assertForbidden();
        $this->get(route('police.reports.show', $police))->assertForbidden();
        $this->get(route('police.reports.attachments.download', [$police, $police->attachments()->create([
            'disk' => 'local', 'path' => 'private/police.jpg', 'original_name' => 'police.jpg',
            'mime_type' => 'image/jpeg', 'size' => 10,
        ])]))->assertForbidden();
        $this->get(route('police.staff.reports.index'))->assertForbidden();
        $this->get(route('community.staff.reports.index'))->assertForbidden();
        $this->post(route('police.reports.track.verify'), [
            'reference' => 'PC-2026-ABCDEFGHIJKL', 'tracking_code' => 'ABCD-12345678',
        ])->assertForbidden();
        $this->get(route('community.index'))->assertForbidden();
        $this->getJson(route('search.suggestions', ['q' => 'Private']))
            ->assertOk()->assertJsonMissing(['title' => 'Private community report'])->assertJsonMissing(['title' => 'Private police report']);
    }

    public function test_only_super_admin_can_access_user_and_administrator_management(): void
    {
        foreach (['citizen', 'municipal_admin', 'municipal_staff'] as $role) {
            $user = $this->user($role, Municipality::query()->first());
            $this->actingAs($user)->get(route('super-admin.dashboard'))->assertForbidden();
            $this->get(route('super-admin.users'))->assertForbidden();
            $this->get(route('super-admin.administrators'))->assertForbidden();
            $this->get(route('super-admin.account'))->assertForbidden();
        }
    }

    public function test_super_admin_can_create_and_reassign_administrator_types(): void
    {
        $superAdmin = $this->user('super_admin');
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $peja = Municipality::query()->where('code', 'like', 'pej%')->firstOrFail();

        $this->actingAs($superAdmin)->post(route('super-admin.administrators.store'), [
            'name' => 'Prizren Administrator', 'username' => 'prizren-admin',
            'email' => 'prizren-admin@example.test', 'municipality_id' => $prizren->id,
            'administrator_type' => 'municipal_admin', 'role' => 'super_admin',
            'password' => 'Strong-temp-password-123!', 'password_confirmation' => 'Strong-temp-password-123!',
        ])->assertRedirect();

        $administrator = User::query()->where('username', 'prizren-admin')->firstOrFail();
        $this->assertSame('municipal_admin', $administrator->role);
        $this->assertSame($prizren->id, $administrator->municipality_id);
        $this->assertTrue(Hash::check('Strong-temp-password-123!', $administrator->password));
        $this->assertDatabaseHas('super_admin_audits', ['target_user_id' => $administrator->id, 'action' => 'municipal_admin_created']);

        $this->actingAs($administrator)->get(route('municipal.dashboard'))->assertOk()->assertSee($prizren->nameFor('en'));
        $this->get(route('municipal.dashboard', ['municipality_id' => $peja->id]))->assertOk()->assertSee($prizren->nameFor('en'))->assertDontSee($peja->nameFor('en'));

        $this->actingAs($superAdmin)->patch(route('super-admin.administrators.update', $administrator), [
            'name' => 'Prizren Administrator', 'email' => 'prizren-admin@example.test',
            'municipality_id' => $peja->id, 'administrator_type' => 'municipal_admin', 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame($peja->id, $administrator->fresh()->municipality_id);
        $this->assertDatabaseHas('super_admin_audits', ['target_user_id' => $administrator->id, 'action' => 'administrator_updated']);
    }

    public function test_municipal_dashboard_translates_its_explanatory_content_for_bosnian_and_turkish(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $administrator = $this->user('municipal_admin', $municipality);
        $copy = [
            'bs' => [
                'Općinska uprava',
                'Upravljanje infrastrukturom zajednice, prijavama građana, javnim obavijestima i građanskim volonterskim inicijativama u stvarnom vremenu.',
                'Ključni općinski pokazatelji',
                'Tok radnih naloga',
                'Operativni alati',
            ],
            'tr' => [
                'Belediye yönetimi',
                'Topluluk altyapısı, vatandaş bildirimleri, kamu duyuruları ve gönüllü girişimleri gerçek zamanlı olarak yönetir.',
                'Belediye temel göstergeleri',
                'İş emri süreci',
                'Operasyon araçları',
            ],
        ];

        foreach ($copy as $locale => $phrases) {
            $administrator->forceFill(['preferred_locale' => $locale])->save();
            $response = $this->actingAs($administrator)->get(route('municipal.dashboard'))
                ->assertOk()->assertSee('lang="'.$locale.'"', false);

            foreach ($phrases as $phrase) {
                $response->assertSee($phrase);
            }
            $response->assertDontSee('Real-time governance for community infrastructure');
        }
    }

    public function test_super_admin_can_create_police_admin_and_change_administrator_type(): void
    {
        $superAdmin = $this->user('super_admin');
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();

        $this->actingAs($superAdmin)->post(route('super-admin.administrators.store'), [
            'name' => 'Police Administrator', 'username' => 'police-admin-prizren',
            'email' => 'police-admin@example.test', 'municipality_id' => $prizren->id,
            'administrator_type' => 'police_admin', 'role' => 'super_admin',
            'password' => 'Strong-temp-password-123!', 'password_confirmation' => 'Strong-temp-password-123!',
        ])->assertRedirect();

        $administrator = User::query()->where('username', 'police-admin-prizren')->firstOrFail();
        $this->assertSame('police_admin', $administrator->role);
        auth()->logout();
        $this->post(route('login.store'), [
            'email' => $administrator->email,
            'password' => 'Strong-temp-password-123!',
        ])->assertRedirect(route('police.admin.dashboard'));

        $this->actingAs($superAdmin)->patch(route('super-admin.administrators.update', $administrator), [
            'name' => $administrator->name, 'email' => $administrator->email,
            'municipality_id' => $prizren->id, 'administrator_type' => 'municipal_admin', 'is_active' => 1,
        ])->assertRedirect();
        $this->assertSame('municipal_admin', $administrator->fresh()->role);
    }

    public function test_municipal_admin_cannot_create_another_admin_or_reassign_their_own_account(): void
    {
        $prizren = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $admin = $this->user('municipal_admin', $prizren);

        $this->actingAs($admin)->post(route('super-admin.administrators.store'), [
            'name' => 'Outside Admin', 'username' => 'outside-admin', 'email' => 'outside@example.test',
            'municipality_id' => 4, 'administrator_type' => 'municipal_admin', 'password' => 'Strong-temp-password-123!',
            'password_confirmation' => 'Strong-temp-password-123!',
        ])->assertForbidden();
        $this->patch(route('super-admin.administrators.update', $admin), [
            'name' => 'Promoted', 'email' => $admin->email, 'municipality_id' => 4, 'administrator_type' => 'police_admin', 'is_active' => 1,
        ])->assertForbidden();
        $this->assertSame('municipal_admin', $admin->fresh()->role);
        $this->assertSame($prizren->id, $admin->fresh()->municipality_id);
    }

    public function test_username_login_and_inactive_account_enforcement(): void
    {
        $user = $this->user('super_admin');
        $user->forceFill(['username' => 'daris', 'password' => 'daris123'])->save();

        $this->withSession(['url.intended' => route('police.reports.index')])
            ->post(route('login.store'), ['email' => 'daris', 'password' => 'daris123'])
            ->assertRedirect(route('super-admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);

        $this->actingAs($user)->patch(route('super-admin.users.status', $user), ['is_active' => 0])->assertForbidden();
    }

    public function test_deactivated_users_are_logged_out_and_the_change_is_audited(): void
    {
        $superAdmin = $this->user('super_admin');
        $citizen = $this->user('citizen');
        $this->actingAs($superAdmin)->patch(route('super-admin.users.status', $citizen), ['is_active' => 0])->assertRedirect();
        $this->assertFalse($citizen->fresh()->is_active);
        $this->assertDatabaseHas('super_admin_audits', ['target_user_id' => $citizen->id, 'action' => 'user_deactivated']);

        $this->actingAs($citizen->fresh())->get(route('police.reports.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
        $this->post(route('login.store'), ['email' => $citizen->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
    }

    public function test_super_admin_can_update_own_account_only_after_current_password_confirmation(): void
    {
        $admin = $this->user('super_admin');
        $this->actingAs($admin)->put(route('super-admin.account.update'), [
            'name' => 'Platform Operator', 'username' => 'platform-operator', 'email' => 'operator@example.test',
            'current_password' => 'password', 'password' => 'New-secure-password-123!',
            'password_confirmation' => 'New-secure-password-123!',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('platform-operator', $admin->fresh()->username);
        $this->assertTrue(Hash::check('New-secure-password-123!', $admin->fresh()->password));
        $this->assertDatabaseHas('super_admin_audits', ['target_user_id' => $admin->id, 'action' => 'super_admin_account_updated']);
    }

    public function test_super_admin_sends_password_reset_link_and_target_can_complete_secure_reset(): void
    {
        Notification::fake();
        $superAdmin = $this->user('super_admin');
        $administrator = $this->user('municipal_admin', Municipality::query()->where('code', 'prizren')->firstOrFail());

        $this->actingAs($superAdmin)->post(route('super-admin.administrators.password-reset', $administrator))
            ->assertRedirect();
        Notification::assertSentTo($administrator, ResetPassword::class);
        $this->assertDatabaseHas('super_admin_audits', [
            'target_user_id' => $administrator->id,
            'action' => 'administrator_password_reset_requested',
        ]);

        $reset = Notification::sent($administrator, ResetPassword::class)->first();
        auth()->logout();
        $this->post(route('password.update'), [
            'token' => $reset->token,
            'email' => $administrator->email,
            'password' => 'Updated-secure-password-456!',
            'password_confirmation' => 'Updated-secure-password-456!',
        ])->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('Updated-secure-password-456!', $administrator->fresh()->password));
    }

    private function user(string $role, ?Municipality $municipality = null): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'municipality_id' => $municipality?->id])->save();

        return $user;
    }

    private function report(User $user, Municipality $municipality, string $type, string $title): PoliceReport
    {
        return PoliceReport::create([
            'reference' => strtoupper($type).'-'.uniqid(), 'user_id' => $user->id,
            'report_type' => $type, 'category' => 'other', 'title' => $title,
            'description' => 'Sensitive test report contents are not available to platform administrators.',
            'municipality' => $municipality->name_en, 'municipality_id' => $municipality->id,
            'status' => 'submitted', 'is_anonymous' => false,
        ]);
    }
}
