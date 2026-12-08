<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\MunicipalityAnnouncement;
use App\Models\User;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class HomePageLocalizationSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_remains_available_before_bosnian_and_turkish_name_migration(): void
    {
        $this->withoutVite();
        app(MunicipalitySeeder::class)->run();
        $municipality = Municipality::query()->firstOrFail();
        $administrator = User::factory()->create(['municipality_id' => $municipality->id]);
        MunicipalityAnnouncement::query()->create([
            'municipality_id' => $municipality->id,
            'created_by_user_id' => $administrator->id,
            'title' => 'Fictional pre-migration announcement',
            'description' => 'Fictional public information for the schema compatibility check.',
            'category' => 'community',
            'published_at' => now(),
            'is_published' => true,
        ]);
        Schema::table('municipalities', function ($table): void {
            $table->dropColumn(['name_bs', 'name_tr']);
        });
        Schema::table('community_categories', function ($table): void {
            $table->dropColumn(['name_bs', 'name_tr']);
        });

        $this->get(route('home'))->assertOk()
            ->assertSee('Fictional pre-migration announcement')
            ->assertSee($municipality->name_en);
    }
}
