<?php

namespace Database\Seeders;

use App\Models\VolunteerAchievement;
use Illuminate\Database\Seeder;

class TogetherAchievementSeeder extends Seeder
{
    public function run(): void
    {
        $achievements = [
            ['slug' => 'first-activity', 'name' => 'First steps', 'description' => 'Complete your first verified volunteer activity.', 'icon' => 'hand-heart', 'required_minutes' => 1, 'category' => 'first_activity'],
            ['slug' => 'ten-hours', 'name' => 'Community contributor', 'description' => 'Earn 10 verified volunteer hours.', 'icon' => 'heart-handshake', 'required_minutes' => 600, 'category' => null],
            ['slug' => 'twenty-five-hours', 'name' => 'Dedicated volunteer', 'description' => 'Earn 25 verified volunteer hours.', 'icon' => 'badge-check', 'required_minutes' => 1500, 'category' => null],
            ['slug' => 'fifty-hours', 'name' => 'Community champion', 'description' => 'Earn 50 verified volunteer hours.', 'icon' => 'award', 'required_minutes' => 3000, 'category' => null],
            ['slug' => 'nature-steward', 'name' => 'Nature steward', 'description' => 'Complete a verified environmental activity.', 'icon' => 'trees', 'required_minutes' => 60, 'category' => 'environment'],
        ];

        foreach ($achievements as $achievement) {
            VolunteerAchievement::updateOrCreate(['slug' => $achievement['slug']], $achievement);
        }
    }
}
