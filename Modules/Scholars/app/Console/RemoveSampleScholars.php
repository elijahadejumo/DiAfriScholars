<?php

namespace Modules\Scholars\Console;

use Illuminate\Console\Command;
use Modules\Scholars\Models\Scholar;

class RemoveSampleScholars extends Command
{
    protected $signature = 'scholars:remove-samples {--force}';

    protected $description = 'Delete the fictional sample scholars (homepages on the reserved .example domain) and their features.';

    public function handle(): int
    {
        $samples = Scholar::query()->where('links', 'like', '%.example%')->get();
        if ($samples->isEmpty()) {
            $this->info('No sample records found.');

            return self::SUCCESS;
        }

        if (! $this->option('force') && ! $this->confirm("Delete {$samples->count()} fictional sample records?")) {
            return self::FAILURE;
        }

        $samples->each->delete();
        $this->info("Deleted {$samples->count()} sample records. Remember to set CATALOG_SAMPLE_DATA=false.");

        return self::SUCCESS;
    }
}
