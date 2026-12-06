<?php

namespace Modules\Connect\Console;

use Illuminate\Console\Command;
use Modules\Connect\Models\ConnectProfile;

class ExpireConnect extends Command
{
    protected $signature = 'connect:expire';

    protected $description = 'Take Connect entries that were not renewed within 12 months off public profiles.';

    public function handle(): int
    {
        $this->info('Expired: '.ConnectProfile::syncExpired());

        return self::SUCCESS;
    }
}
