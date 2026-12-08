<?php

namespace Database\Factories;

use App\Models\CivicRewardPointRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CivicRewardPointRule>
 */
class CivicRewardPointRuleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contribution_type' => fake()->unique()->slug(2),
            'points' => fake()->numberBetween(1, 100),
            'is_active' => true,
        ];
    }
}
