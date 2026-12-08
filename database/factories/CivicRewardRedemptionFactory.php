<?php

namespace Database\Factories;

use App\Models\CivicReward;
use App\Models\CivicRewardRedemption;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<CivicRewardRedemption>
 */
class CivicRewardRedemptionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reference' => (string) Str::uuid(),
            'request_key' => (string) Str::uuid(),
            'user_id' => User::factory(),
            'civic_reward_id' => CivicReward::factory(),
            'points_cost' => 100,
            'status' => self::STATUS_PENDING,
            'requested_at' => now(),
        ];
    }
}
