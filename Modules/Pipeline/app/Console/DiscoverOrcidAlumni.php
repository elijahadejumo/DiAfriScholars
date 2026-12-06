<?php

namespace Modules\Pipeline\Console;

use Illuminate\Console\Command;
use Modules\Pipeline\Services\OrcidAlumniDiscovery;
use Modules\Scholars\Support\Countries;

class DiscoverOrcidAlumni extends Command
{
    protected $signature = 'pipeline:orcid-alumni
        {--country=* : African ISO country codes (default: all 54)}
        {--institutions=5 : Universities to search per country, largest first}
        {--per-institution=200 : ORCID records to scan per university}
        {--limit=100 : Maximum new leads in total}';

    protected $description = 'Find PRIVATE leads who studied at an African university (ORCID) and now work outside Africa.';

    public function handle(OrcidAlumniDiscovery $discovery): int
    {
        $countries = array_map('strtoupper', $this->option('country') ?: Countries::AFRICA);
        $remaining = (int) $this->option('limit');

        foreach ($countries as $country) {
            if (! Countries::isAfrican($country)) {
                $this->warn("Skipping {$country}: not an African country.");

                continue;
            }
            if ($remaining <= 0) {
                break;
            }

            $this->info(Countries::name($country).': '.count($discovery->universities($country)).' universities with ROR IDs');
            $stats = $discovery->run($country, (int) $this->option('institutions'), (int) $this->option('per-institution'), $remaining,
                fn ($uni, $s) => $this->line("  {$uni}: {$s['created']} new leads so far ({$s['checked']} records checked)"));
            $remaining -= $stats['created'];
        }

        $this->info('Done: '.((int) $this->option('limit') - $remaining).' new leads.');

        return self::SUCCESS;
    }
}
