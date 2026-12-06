<?php

namespace Modules\Scholars\Database\Seeders;

use Illuminate\Database\Seeder;

class ScholarsDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Fictional sample records only; real records arrive through the reviewed pipeline.
        if (! app()->isProduction()) {
            $this->call(SampleScholarsSeeder::class);
        }
    }
}
