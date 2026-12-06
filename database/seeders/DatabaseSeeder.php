<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Features\Database\Seeders\FeaturesDatabaseSeeder;
use Modules\Scholars\Database\Seeders\ScholarsDatabaseSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Module seeders run in dependency order:
     * Features references Scholars.
     */
    public function run(): void
    {
        $this->call([
            ScholarsDatabaseSeeder::class,
            FeaturesDatabaseSeeder::class,
        ]);
    }
}
