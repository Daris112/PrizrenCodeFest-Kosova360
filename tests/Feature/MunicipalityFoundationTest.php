<?php

namespace Tests\Feature;

use App\Models\Municipality;
use App\Models\PoliceReport;
use App\Models\User;
use App\Support\SupportedLocale;
use Database\Seeders\MunicipalitySeeder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MunicipalityFoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_38_municipalities_with_unique_codes_and_slugs(): void
    {
        $this->seed(MunicipalitySeeder::class);

        $this->assertSame(38, Municipality::query()->count());
        $this->assertSame(38, Municipality::query()->distinct()->count('code'));
        $this->assertSame(38, Municipality::query()->distinct()->count('slug'));
        $this->assertSame(0, Municipality::query()->whereNull('slug')->orWhere('slug', '')->count());
        $this->assertSame(0, Municipality::query()->whereNull('description')->count());
        $this->assertSame(0, Municipality::query()->whereNull('created_at')->count());
        $this->assertSame(0, Municipality::query()->whereNull('updated_at')->count());
        $this->assertSame(38, Municipality::query()->active()->count());

        $south = Municipality::query()->where('code', 'mitrovicë-jugut')->firstOrFail();
        $north = Municipality::query()->where('code', 'mitrovicë-veriut')->firstOrFail();

        $this->assertNotSame($south->id, $north->id);
        $this->assertNotSame($south->code, $north->code);
        $this->assertNotSame($south->slug, $north->slug);
        $this->assertSame('Mitrovicë e Jugut', $south->name_sq);
        $this->assertSame('Mitrovicë e Veriut', $north->name_sq);
    }

    public function test_seeder_is_repeatable_and_preserves_existing_and_unrelated_records(): void
    {
        $this->seed(MunicipalitySeeder::class);

        $prishtina = Municipality::query()->where('code', 'prishtinë')->firstOrFail();
        $prishtina->update([
            'slug' => 'curated-prishtina-slug',
            'name_en' => 'Curated display name',
            'is_active' => false,
        ]);
        $prishtina->forceFill(['created_at' => null])->save();
        $prishtinaId = $prishtina->id;
        $prishtinaSlug = $prishtina->slug;

        $unrelated = Municipality::create([
            'code' => 'custom-reference',
            'slug' => 'custom-reference',
            'name_sq' => 'Custom SQ',
            'name_sr' => 'Custom SR',
            'name_en' => 'Custom EN',
            'description' => 'Keep this record',
            'is_active' => false,
        ]);

        $this->seed(MunicipalitySeeder::class);

        $this->assertSame(39, Municipality::query()->count());
        $this->assertSame($prishtinaId, $prishtina->fresh()->id);
        $this->assertSame('prishtinë', $prishtina->fresh()->code);
        $this->assertSame($prishtinaSlug, $prishtina->fresh()->slug);
        $this->assertSame('Pristina', $prishtina->fresh()->name_en);
        $this->assertTrue($prishtina->fresh()->is_active);
        $this->assertNotEmpty($prishtina->fresh()->description);
        $this->assertNotNull($prishtina->fresh()->created_at);
        $this->assertSame('Keep this record', $unrelated->fresh()->description);
        $this->assertFalse($unrelated->fresh()->is_active);
    }

    public function test_model_exposes_the_existing_municipality_relationships_and_active_scope(): void
    {
        $this->seed(MunicipalitySeeder::class);

        $municipality = Municipality::query()->where('code', 'prishtinë')->firstOrFail();
        $admin = User::factory()->create();
        $admin->forceFill(['municipality_id' => $municipality->id, 'role' => 'municipal_admin'])->save();
        $staff = User::factory()->create();
        $staff->forceFill(['municipality_id' => $municipality->id, 'role' => 'municipal_staff'])->save();

        $this->assertSame(38, Municipality::query()->active()->count());
        $this->assertSame('Prishtinë', $municipality->nameFor('sq'));
        $this->assertSame('Priština', $municipality->nameFor('sr'));
        $this->assertSame(2, $municipality->users()->count());
        $this->assertSame([$admin->id], $municipality->administrators()->pluck('id')->all());

        foreach ([
            'users', 'administrators', 'localities', 'departments', 'reports',
            'volunteerActivities', 'campaigns', 'communityProjects', 'announcements',
        ] as $relationship) {
            $this->assertInstanceOf(HasMany::class, $municipality->{$relationship}());
        }

        $this->assertSame('municipalities', $municipality->departments()->getRelated()->municipality()->getRelated()->getTable());
        $this->assertSame('users', $municipality->administrators()->getRelated()->getTable());
        $this->assertSame('police_reports', $municipality->reports()->getRelated()->getTable());
        $this->assertSame('volunteer_activities', $municipality->volunteerActivities()->getRelated()->getTable());
        $this->assertSame('community_campaigns', $municipality->campaigns()->getRelated()->getTable());
        $this->assertSame('community_project_proposals', $municipality->communityProjects()->getRelated()->getTable());
        $this->assertSame('municipality_announcements', $municipality->announcements()->getRelated()->getTable());
        $this->assertSame('municipality_localities', $municipality->localities()->getRelated()->getTable());
    }

    public function test_english_and_albanian_use_albanian_names_for_all_municipalities(): void
    {
        $this->seed(MunicipalitySeeder::class);
        $municipality = Municipality::query()->where('code', 'prishtinë')->firstOrFail();
        $municipality->forceFill([
            'name_sr' => 'Test Serbian name',
            'name_bs' => 'Test Bosnian name',
            'name_tr' => 'Test Turkish name',
            'name_rom' => 'Test Romani name',
        ])->save();

        foreach (Municipality::query()->get() as $record) {
            $this->assertNotEmpty($record->name_sq);
            $this->assertSame($record->name_sq, $record->nameFor('en'), $record->code);
            $this->assertSame($record->name_sq, $record->nameFor('sq'), $record->code);
        }

        $this->assertSame('Test Serbian name', $municipality->nameFor('sr'));
        $this->assertSame('Test Bosnian name', $municipality->nameFor('bs'));
        $this->assertSame('Test Turkish name', $municipality->nameFor('tr'));
        $this->assertSame('Test Romani name', $municipality->nameFor('rom-x-kos'));
        $this->assertSame('name_sq', SupportedLocale::localizedNameColumn('municipalities', 'en'));
        $this->assertSame('name_sq', SupportedLocale::localizedNameColumn('municipalities', 'sq'));
        $this->assertSame('name_sr', SupportedLocale::localizedNameColumn('municipalities', 'sr'));
    }

    public function test_english_and_albanian_resolve_legacy_municipality_name_snapshots(): void
    {
        $this->seed(MunicipalitySeeder::class);
        $report = new PoliceReport(['municipality' => 'Peja']);

        $this->assertSame('Pejë', $report->municipalityNameFor('en'));
        $this->assertSame('Pejë', $report->municipalityNameFor('sq'));
        $this->assertSame('Peja', $report->municipalityNameFor('bs'));
        $this->assertSame('Pejë', $report->municipalityDisplayNameFor('en'));
        $this->assertSame('Peja', $report->municipalityDisplayNameFor('bs'));

        $relatedReport = new PoliceReport([
            'municipality' => 'Pristina',
            'municipality_id' => Municipality::query()->where('code', 'prishtinë')->value('id'),
        ]);
        $this->assertSame('Prishtinë', $relatedReport->municipalityDisplayNameFor('en'));
        $this->assertSame('Priština', $relatedReport->municipalityDisplayNameFor('sr'));
    }

    public function test_database_foreign_key_rejects_unknown_municipality_for_user(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['municipality_id' => 999999]);

        $this->expectException(QueryException::class);
        $user->save();
    }
}
