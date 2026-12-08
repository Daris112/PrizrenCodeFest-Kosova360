<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\User;
use Database\Seeders\CommunityReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationMunicipalityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->seed(CommunityReferenceSeeder::class);
    }

    public function test_registration_requires_a_municipality_and_uses_translated_validation(): void
    {
        $this->withSession(['locale' => 'sq'])
            ->post(route('register.store'), $this->registrationData())
            ->assertRedirect()
            ->assertSessionHasErrors([
                'municipality_id' => 'Zgjidhni komunën tuaj për të vazhduar.',
            ]);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_rejects_invalid_and_inactive_municipality_ids(): void
    {
        $this->post(route('register.store'), $this->registrationData(['municipality_id' => 999999]))
            ->assertSessionHasErrors('municipality_id');

        $inactive = Municipality::query()->firstOrFail();
        $inactive->update(['is_active' => false]);

        $this->post(route('register.store'), $this->registrationData(['municipality_id' => $inactive->id]))
            ->assertSessionHasErrors('municipality_id');

        $this->assertDatabaseCount('users', 0);
    }

    public function test_valid_registration_saves_home_municipality_and_never_accepts_a_client_role(): void
    {
        $municipality = Municipality::query()->where('code', 'prishtinë')->firstOrFail();

        $this->post(route('register.store'), $this->registrationData([
            'municipality_id' => $municipality->id,
            'role' => 'super_admin',
            'municipality' => 'untrusted-value',
        ]))->assertRedirect(route('home'));

        $user = User::query()->where('email', 'citizen@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($user);
        $this->assertSame('citizen', $user->role);
        $this->assertSame($municipality->id, $user->municipality_id);
        $this->assertSame($municipality->id, $user->municipality->id);
    }

    public function test_registration_lists_all_active_municipalities_in_the_selected_language(): void
    {
        $locales = [
            'en' => ['Home municipality', 'Choose your municipality', 'name_sq'],
            'sq' => ['Komuna e banimit', 'Zgjidhni komunën', 'name_sq'],
            'sr' => ['Општина пребивалишта', 'Изаберите општину', 'name_sr'],
        ];

        foreach ($locales as $locale => [$label, $placeholder, $nameColumn]) {
            $response = $this->withSession(['locale' => $locale])
                ->get(route('register'))
                ->assertOk()
                ->assertSee($label)
                ->assertSee($placeholder);

            foreach (Municipality::query()->active()->get() as $municipality) {
                $response->assertSee('value="'.$municipality->id.'"', false)
                    ->assertSee($municipality->{$nameColumn});
            }
        }

        $this->assertSame(38, Municipality::query()->active()->count());
    }

    public function test_existing_citizen_without_municipality_can_log_in_and_complete_account_safely(): void
    {
        $citizen = User::factory()->create(['municipality_id' => null]);
        $municipality = Municipality::query()->where('code', 'prishtinë')->firstOrFail();

        $this->post(route('login.store'), [
            'email' => $citizen->email,
            'password' => 'password',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($citizen);
        $this->get(route('account.complete.edit'))
            ->assertOk()
            ->assertSee(__('navigation.complete_profile'));

        $this->put(route('account.complete.municipality.update'), ['municipality_id' => $municipality->id])
            ->assertRedirect(route('home'));

        $this->assertSame($municipality->id, $citizen->fresh()->municipality_id);
        $this->actingAs($citizen->fresh())
            ->put(route('account.complete.municipality.update'), ['municipality_id' => 1])
            ->assertForbidden();
        $this->assertSame($municipality->id, $citizen->fresh()->municipality_id);
    }

    public function test_profile_update_cannot_change_the_users_home_municipality(): void
    {
        $home = Municipality::query()->where('code', 'prishtinë')->firstOrFail();
        $other = Municipality::query()->where('code', 'prizren')->firstOrFail();
        $citizen = User::factory()->create();
        $citizen->forceFill(['municipality_id' => $home->id])->save();

        $this->actingAs($citizen)
            ->put(route('volunteering.profile.update'), [
                'municipality_id' => $other->id,
                'biography' => 'A fictional demo profile.',
                'interests' => ['environment'],
                'is_public' => false,
            ])
            ->assertRedirect();

        $this->assertSame($home->id, $citizen->fresh()->municipality_id);
    }

    public function test_institutional_roles_keep_their_permissions_and_cannot_use_citizen_completion(): void
    {
        $municipality = Municipality::query()->where('code', 'prishtinë')->firstOrFail();
        $policeStaff = User::factory()->create();
        $policeStaff->forceFill(['role' => 'police_staff'])->save();

        $this->actingAs($policeStaff)
            ->get(route('police.staff.reports.index'))
            ->assertOk();
        $this->get(route('account.complete.edit'))->assertNotFound();
        $this->assertSame('police_staff', $policeStaff->fresh()->role);

        $municipalAdmin = User::factory()->create();
        $municipalAdmin->forceFill([
            'role' => 'municipal_admin',
            'municipality_id' => $municipality->id,
        ])->save();

        $this->get(route('account.complete.edit'))->assertNotFound();
        $this->assertSame('municipal_admin', $municipalAdmin->fresh()->role);
        $this->assertSame($municipality->id, $municipalAdmin->fresh()->municipality_id);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_replace([
            'name' => 'Example Citizen',
            'email' => 'citizen@example.test',
            'password' => 'Very-Secure-Password-123!',
            'password_confirmation' => 'Very-Secure-Password-123!',
        ], $overrides);
    }
}
