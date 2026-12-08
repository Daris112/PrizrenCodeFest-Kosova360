<?php

namespace Tests\Feature;

use App\Models\CommunityCategory;
use Database\Seeders\CommunityCategorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CommunityCategorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_restores_the_original_categories_idempotently_and_preserves_existing_ids(): void
    {
        $existingCategory = CommunityCategory::query()->create([
            'slug' => 'roads-transportation',
            'name_sq' => 'Old Albanian label',
            'name_sr' => 'Old Serbian label',
            'name_en' => 'Old English label',
            'description' => 'Old description',
            'is_active' => false,
            'sort_order' => 99,
        ]);
        $unrelatedCategory = CommunityCategory::query()->create([
            'slug' => 'unrelated-custom-category',
            'name_sq' => 'Kategori e personalizuar',
            'name_sr' => 'Prilagođena kategorija',
            'name_en' => 'Custom category',
            'description' => 'Unrelated category record.',
            'is_active' => false,
            'sort_order' => 99,
        ]);

        app(CommunityCategorySeeder::class)->run();

        $this->assertDatabaseCount('community_categories', 21);
        $this->assertSame($existingCategory->id, CommunityCategory::query()->where('slug', 'roads-transportation')->value('id'));
        $this->assertDatabaseHas('community_categories', [
            'slug' => 'roads-transportation',
            'name_sq' => 'Rrugë dhe transport',
            'name_sr' => 'Putevi i prevoz',
            'name_en' => 'Roads and transportation',
            'name_bs' => 'Ceste i saobraćaj',
            'name_tr' => 'Yollar ve ulaşım',
            'description' => 'Road and transportation infrastructure problems.',
            'is_active' => true,
            'sort_order' => 1,
        ]);
        $this->assertDatabaseHas('community_categories', [
            'id' => $unrelatedCategory->id,
            'slug' => 'unrelated-custom-category',
            'name_en' => 'Custom category',
            'is_active' => false,
            'sort_order' => 99,
        ]);

        $seededSlugs = CommunityCategory::query()
            ->where('slug', '!=', 'unrelated-custom-category')
            ->orderBy('sort_order')
            ->pluck('slug')
            ->all();

        $this->assertSame([
            'roads-transportation',
            'street-lighting-electricity',
            'waste-cleanliness',
            'water-sewage',
            'parks-public-spaces',
            'buildings-infrastructure',
            'environment-nature',
            'public-services',
            'animals-welfare',
            'other-community',
            'damaged-roads',
            'broken-streetlights',
            'waste-dumping',
            'water-supply',
            'sewage-drainage',
            'parks-playgrounds',
            'public-infrastructure',
            'environmental',
            'public-space',
            'other-municipal',
        ], $seededSlugs);
        $this->assertSame(20, CommunityCategory::query()->where('is_active', true)->count());

        app(CommunityCategorySeeder::class)->run();

        $this->assertDatabaseCount('community_categories', 21);
        $this->assertSame(21, CommunityCategory::query()->distinct('slug')->count('slug'));
    }
}
