<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\User;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
    }

    public function test_each_account_type_has_an_accessible_logout_control_and_can_log_out(): void
    {
        $municipality = Municipality::query()->where('code', 'prizren')->firstOrFail();

        foreach (['citizen', 'volunteer_organizer', 'police_staff', 'police_admin', 'municipal_staff', 'municipal_admin', 'super_admin'] as $role) {
            $user = User::factory()->create();
            $user->forceFill([
                'role' => $role,
                'municipality_id' => in_array($role, ['police_admin', 'municipal_admin', 'police_staff', 'municipal_staff'], true)
                    ? $municipality->id
                    : null,
            ])->save();

            $response = $this->actingAs($user)->get(route('home'))
                ->assertOk()
                ->assertSee(__('navigation.logout'))
                ->assertSee('method="POST" action="'.route('logout').'"', false);
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

            $previousToken = session()->token();
            $logoutResponse = $this->post(route('logout'))
                ->assertRedirect(route('home'));
            $this->assertStringContainsString('no-store', $logoutResponse->headers->get('Cache-Control'));
            $this->assertGuest();
            $this->assertNotSame($previousToken, session()->token());
            $this->get(route('super-admin.dashboard'))->assertRedirect(route('login'));
        }

        $this->get(route('logout'))->assertStatus(405);
    }

    public function test_citizen_and_administrator_account_links_are_role_specific(): void
    {
        $citizen = User::factory()->create();
        $citizen->forceFill(['role' => 'citizen'])->save();
        $this->actingAs($citizen)->get(route('home'))
            ->assertOk()
            ->assertSee(__('navigation.my_activity'))
            ->assertSee(__('navigation.my_account'))
            ->assertDontSee(__('navigation.super_admin'));

        $policeAdministrator = User::factory()->create();
        $policeAdministrator->forceFill([
            'role' => 'police_admin',
            'municipality_id' => Municipality::query()->where('code', 'prizren')->value('id'),
        ])->save();
        $this->actingAs($policeAdministrator)->get(route('home'))
            ->assertOk()
            ->assertSee(__('navigation.police_administration'))
            ->assertDontSee(__('navigation.my_activity'));

        $communityAdministrator = User::factory()->create();
        $communityAdministrator->forceFill([
            'role' => 'municipal_admin',
            'municipality_id' => Municipality::query()->where('code', 'prizren')->value('id'),
        ])->save();
        $this->actingAs($communityAdministrator)->get(route('home'))
            ->assertOk()
            ->assertSee(__('navigation.municipal_dashboard'))
            ->assertDontSee(__('navigation.police_administration'));
    }

    public function test_navigation_translations_include_account_and_logout_labels_in_all_supported_languages(): void
    {
        foreach (['en', 'sq', 'sr'] as $locale) {
            app()->setLocale($locale);
            $this->assertNotSame('navigation.logout', __('navigation.logout'));
            $this->assertNotSame('navigation.account', __('navigation.account'));
            $this->assertNotSame('navigation.my_account', __('navigation.my_account'));
        }
    }
}
