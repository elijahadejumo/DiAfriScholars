<?php

namespace Modules\Pipeline\Console;

use Illuminate\Console\Command;
use Illuminate\Http\Client\ConnectionException;
use Modules\Pipeline\Services\CommitteeImporter;
use Modules\Pipeline\Services\CommitteeSource;

class ImportCommittees extends Command
{
    protected $signature = 'pipeline:committees
        {url* : Committee pages: researchr (conf.researchr.org, msrconf.org; a conference home page reads every committee), USENIX, CHI, INFOCOM or any page listing "Name (Institution, Country)"}
        {--dry-run : Report who would become a lead, without saving anything}
        {--recheck : Also check people already checked in the last 180 days}';

    protected $description = 'Find PRIVATE leads among conference committee members whose ORCID or OpenAlex record documents an African tie.';

    public function handle(CommitteeSource $source, CommitteeImporter $importer): int
    {
        $members = collect();
        foreach ($this->argument('url') as $url) {
            $pages = $source->committeeUrls($url);
            $this->info(count($pages).' committee page(s) on '.$url);
            foreach ($pages as $page) {
                $members = $members->merge($source->members($page));
            }
        }
        // One check per person, however many committees or conferences list them.
        $members = $members->unique(fn ($m) => $m['orcid'] ?? CommitteeImporter::nameKey($m['name']).'|'.CommitteeImporter::institutionKey($m['affiliation']))->values();
        $this->info("{$members->count()} people to check.");

        $tally = [];
        $found = [];
        $failedInARow = 0;
        $bar = $this->output->createProgressBar($members->count());
        foreach ($members as $m) {
            try {
                $result = $importer->check($m, (bool) $this->option('dry-run'), (bool) $this->option('recheck'));
                $failedInARow = 0;
            } catch (ConnectionException) {
                // A network blip skips this person (not remembered, so the next run tries again).
                $result = ['status' => 'network_error'];
                if (++$failedInARow >= 10) {
                    $bar->clear();
                    $this->error('Ten lookups in a row failed: the network or ORCID is down. Stopping; run again later.');
                    break;
                }
            }
            $tally[$result['status']] = ($tally[$result['status']] ?? 0) + 1;
            if ($result['status'] === 'lead') {
                $found[] = [$m['name'], $m['affiliation'], $m['country'], $result['detail']];
                $bar->clear();
                $this->line("  Lead: {$m['name']} ({$m['affiliation']}): {$result['detail']}");
                $bar->display();
            }
            $bar->advance();
        }
        $bar->finish();
        $this->newLine(2);

        if ($found) {
            $this->table(['Name', 'Institution', 'Country', 'Documented tie'], $found);
        }
        $this->line(collect($tally)->map(fn ($n, $s) => str_replace('_', ' ', $s).": {$n}")->implode(' · '));
        $this->info($this->option('dry-run') ? 'Dry run: nothing saved.' : count($found).' new lead(s) in the review queue.');

        return self::SUCCESS;
    }
}
