<?php

namespace Tests\Feature;

use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
    }

    public function test_homepage_introduces_the_four_systems_and_uses_live_platform_content(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('One Platform. Every Community. A Safer Kosovo.')
            ->assertSee('Police Services')
            ->assertSee('My Community')
            ->assertSee('Together Kosovo')
            ->assertSee('Smart Kosovo')
            ->assertSee('Live platform totals')
            ->assertSee('Find your municipality')
            ->assertDontSee('DEMO MAP')
            ->assertDontSee('DEMONSTRATION VALUES')
            ->assertDontSee('Example North District')
            ->assertSee('is not an emergency response service');
    }

    public function test_community_page_is_live_and_other_unbuilt_destinations_show_preview_pages(): void
    {
        foreach ([
            'privacy',
            'terms',
            'accessibility',
            'contact',
        ] as $routeName) {
            $this->get(route($routeName))
                ->assertOk()
                ->assertSee('The full service has not been built yet');
        }

        $this->get(route('smart.index'))
            ->assertOk()
            ->assertSee('Smart Kosovo – Explore. Discover. Stay Informed.');

        $this->get(route('volunteering.index'))
            ->assertOk()
            ->assertSee('Together Kosovo')
            ->assertSee('Volunteer opportunities');
        $this->get(route('volunteering.activities'))
            ->assertOk()
            ->assertSee('Volunteer opportunities');
        $this->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Community project proposals');

        $this->get(route('community.index'))
            ->assertOk()
            ->assertSee('My Community')
            ->assertSee('Report a community issue');
        $this->get(route('police.index'))->assertOk()->assertSee('Submit a Police Report');
        $this->get(route('police.reports.track'))->assertOk()->assertSee('Private tracking code');
        $this->get(route('login'))->assertOk()->assertSee('Sign in');
        $this->get(route('register'))->assertOk()->assertSee('Create a citizen account');
    }

    public function test_legacy_about_us_url_redirects_to_the_homepage(): void
    {
        $this->get('/about-us')->assertRedirect(route('home'));
    }

    public function test_visitors_can_switch_languages_and_return_to_a_named_page(): void
    {
        $this->get(route('language.switch', ['locale' => 'sq', 'return' => 'home']))
            ->assertRedirect(route('home'));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('lang="sq"', false)
            ->assertSee('Një platformë. Çdo komunitet. Një Kosovë më e sigurt.');
    }

    public function test_homepage_translations_are_available_in_all_supported_languages(): void
    {
        foreach (['en', 'sq', 'sr'] as $locale) {
            $this->withSession(['locale' => $locale])
                ->get(route('home'))
                ->assertOk()
                ->assertDontSee('home.')
                ->assertDontSee('navigation.');
        }
    }

    public function test_language_return_target_cannot_redirect_to_an_external_url(): void
    {
        $this->get('/language/sr?return=https%3A%2F%2Fexample.com')
            ->assertRedirect(route('home'));
    }
}
