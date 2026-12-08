<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteHeaderNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
    }

    public function test_guest_homepage_does_not_expose_the_citizen_rewards_link(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertDontSee('href="'.route('civic-rewards.impact').'"', false);
    }

    public function test_citizen_account_menu_links_to_profile_and_rewards(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);

        $response = $this->actingAs($citizen)->get(route('home'));

        $response->assertOk()
            ->assertSee('href="'.route('activity.index').'#my-account"', false)
            ->assertSee('href="'.route('civic-rewards.impact').'"', false)
            ->assertSee(__('navigation.my_account'))
            ->assertSee(__('navigation.rewards'));
        $this->assertSame(2, substr_count($response->getContent(), 'href="'.route('civic-rewards.impact').'"'));

        $this->actingAs($citizen)->get(route('activity.index'))->assertOk();
        $this->actingAs($citizen)->get(route('civic-rewards.impact'))->assertOk();
    }

    public function test_non_citizen_account_menu_does_not_expose_the_citizen_rewards_link(): void
    {
        $policeStaff = User::factory()->create(['role' => 'police_staff']);

        $this->actingAs($policeStaff)->get(route('home'))
            ->assertOk()
            ->assertDontSee('href="'.route('civic-rewards.impact').'"', false);
    }
}
