<?php

namespace Modules\Pipeline\Console;

use Illuminate\Console\Command;
use Modules\Pipeline\Services\LeadImporter;
use Modules\Scholars\Support\Countries;

class ImportOpenAlexLeads extends Command
{
    protected $signature = 'pipeline:openalex
        {--country=* : African ISO country codes for the affiliation history (default: all 54)}
        {--field= : OpenAlex field IDs, comma-separated, e.g. 20 Economics, 33 Social Sciences, 12 Arts and Humanities, 14 Business, 17 Computer Science. "social" for all social sciences, humanities, economics and business. 0 for all fields}
        {--min-works= : Minimum number of works}
        {--limit=200 : Maximum authors to fetch}';

    protected $description = 'Fetch PRIVATE leads from OpenAlex: authors with an African affiliation history whose latest institution is outside Africa.';

    public function handle(LeadImporter $importer): int
    {
        $countries = array_map('strtoupper', $this->option('country') ?: Countries::AFRICA);
        $option = $this->option('field') ?? (string) config('pipeline.default_field');
        $field = $option === 'social'
            ? LeadImporter::SOCIAL_FIELDS
            : array_values(array_filter(array_map('intval', explode(',', $option))));
        $minWorks = (int) ($this->option('min-works') ?? config('pipeline.min_works'));

        if (! config('pipeline.openalex_api_key')) {
            $this->warn('No OPENALEX_API_KEY set: requests share a small daily budget. Get a free key at https://openalex.org/settings/api');
        }

        // OpenAlex accepts at most 50 values in one filter, so the 54 countries run in two batches.
        $batches = array_chunk($countries, 50);
        $limit = (int) $this->option('limit');
        $created = $skipped = 0;
        foreach ($batches as $i => $batch) {
            $share = (int) ceil(($limit - $created - $skipped) / (count($batches) - $i));
            $this->info('Filter: '.LeadImporter::filter($batch, $field, $minWorks));
            $stats = $importer->run($batch, $field, $minWorks, $share,
                fn ($s) => $this->line("  fetched {$s['seen']} of {$s['total']} matches, {$s['created']} new leads"));
            $created += $stats['created'];
            $skipped += $stats['skipped'];
        }

        $this->info("Done: {$created} new leads, {$skipped} skipped (already known or suppressed). Run pipeline:enrich next.");

        return self::SUCCESS;
    }
}
