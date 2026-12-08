<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class CommunityReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(MunicipalitySeeder::class);
        $this->call(CommunityCategorySeeder::class);
    }
}
