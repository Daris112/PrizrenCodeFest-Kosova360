<?php

namespace Database\Factories;

use App\Models\CivicRewardTransaction;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CivicRewardTransaction>
 */
class CivicRewardTransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'points' => fake()->numberBetween(-100, 100),
            'contribution_type' => 'admin_adjustment',
            'source_type' => null,
            'source_id' => null,
            'reason' => fake()->sentence(),
            'idempotency_reference' => fake()->unique()->uuid(),
            'created_at' => now(),
        ];
    }
}
