<?php

namespace Modules\Pipeline\Console;

use Illuminate\Console\Command;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\PhotoFinder;

class SuggestPhotos extends Command
{
    protected $signature = 'pipeline:photos';

    protected $description = 'Suggest openly licensed photo LINKS (Wikidata / Wikimedia Commons) for open leads with an ORCID iD. Nothing is downloaded.';

    public function handle(PhotoFinder $finder): int
    {
        $leads = Lead::open()->whereNotNull('orcid')->whereNull('photo_url')->get();
        $photos = $finder->wikidataBatch($leads->pluck('orcid')->all());

        $n = 0;
        foreach ($leads as $lead) {
            if ($photo = $photos[$lead->orcid] ?? null) {
                $lead->update(['photo_url' => $photo['url'], 'raw' => array_merge($lead->raw ?? [], ['photo_source' => $photo['source']])]);
                $n++;
            }
        }

        $this->info("Suggested photos for {$n} of {$leads->count()} leads. Reviewers confirm each one.");

        return self::SUCCESS;
    }
}
