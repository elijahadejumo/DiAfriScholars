<?php

namespace Modules\Pipeline\Console;

use Illuminate\Console\Command;
use Modules\Pipeline\Services\CommitteeImporter;
use Modules\Pipeline\Services\CommitteeSource;

class ImportCommittees extends Command
{
    protected $signature = 'pipeline:committees
        {url* : Conference home pages (every committee is read) or single committee pages, on conf.researchr.org or sites like 2026.msrconf.org}
        {--dry-run : Report who would become a lead, without saving anything}';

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
        // One check per person, however many committees they sit on.
        $members = $members->unique(fn ($m) => preg_replace('#^.*/profile/[^/]+/#', '', $m['profile']))->values();
        $this->info("{$members->count()} people to check.");

        $tally = [];
        $found = [];
        $bar = $this->output->createProgressBar($members->count());
        foreach ($members as $m) {
            $result = $importer->check($m, (bool) $this->option('dry-run'));
            $tally[$result['status']] = ($tally[$result['status']] ?? 0) + 1;
            if ($result['status'] === 'lead') {
                $found[] = [$m['name'], $m['affiliation'], $m['country'], $result['detail']];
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
