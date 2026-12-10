<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Only essential bootstrap data is seeded; all operational data is created through the app. */
    public function run(): void
    {
        $this->call(EssentialSetupSeeder::class);
    }
}
