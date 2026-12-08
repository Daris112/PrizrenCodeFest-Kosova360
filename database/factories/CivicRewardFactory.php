<?php

namespace Database\Factories;

use App\Models\CivicReward;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CivicReward>
 */
class CivicRewardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'description' => fake()->sentence(),
            'icon' => 'gift',
            'points_required' => fake()->numberBetween(10, 500),
            'quantity_available' => null,
            'is_active' => true,
            'eligibility_conditions' => null,
            'redemption_instructions' => null,
        ];
    }
}
