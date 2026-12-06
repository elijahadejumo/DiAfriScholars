<?php

namespace Modules\Pipeline\Console;

use Illuminate\Console\Command;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\LeadEnricher;
use Modules\Pipeline\Services\LeadScorer;

class EnrichLeads extends Command
{
    protected $signature = 'pipeline:enrich {--limit=200 : Maximum leads to enrich} {--again : Re-enrich leads already enriched} {--rescore : Only recompute scores, no API calls}';

    protected $description = 'Add ORCID education and employment history to open leads, and re-score them.';

    public function handle(LeadEnricher $enricher, LeadScorer $scorer): int
    {
        if ($this->option('rescore')) {
            $n = 0;
            Lead::open()->each(function (Lead $lead) use ($scorer, &$n) {
                $lead->update(['score' => $scorer->score($lead)]);
                $n++;
            });
            $this->info("Re-scored {$n} open leads.");

            return self::SUCCESS;
        }

        $leads = Lead::open()
            ->when(! $this->option('again'), fn ($q) => $q->whereNull('enriched_at'))
            ->orderByDesc('score')
            ->limit((int) $this->option('limit'))
            ->get();

        $bar = $this->output->createProgressBar($leads->count());
        foreach ($leads as $lead) {
            $enricher->enrich($lead);
            $bar->advance();
            usleep(150_000); // stay well under ORCID's public API rate limit
        }
        $bar->finish();
        $this->newLine();
        $this->info("Enriched {$leads->count()} leads.");
        $this->call('pipeline:photos');

        return self::SUCCESS;
    }
}
