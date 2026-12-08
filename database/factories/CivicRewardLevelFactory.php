<?php

namespace Database\Factories;

use App\Models\CivicRewardLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CivicRewardLevel>
 */
class CivicRewardLevelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level_key' => fake()->unique()->slug(2),
            'name' => fake()->words(2, true),
            'minimum_points' => fake()->numberBetween(0, 1000),
            'sort_order' => fake()->unique()->numberBetween(1, 1000),
        ];
    }
}
