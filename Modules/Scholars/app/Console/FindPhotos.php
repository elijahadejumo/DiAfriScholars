<?php

namespace Modules\Scholars\Console;

use Illuminate\Console\Command;
use Modules\Pipeline\Services\PhotoFinder;
use Modules\Scholars\Models\Scholar;

class FindPhotos extends Command
{
    protected $signature = 'scholars:find-photos';

    protected $description = 'Attach photo LINKS to published scholars without one, only when the match is certain (Wikimedia Commons, or their own page naming them). Photos are optional; scholars without one show an avatar.';

    public function handle(PhotoFinder $finder): int
    {
        $scholars = Scholar::published()->whereNull('photo_url')->where('links', 'not like', '%.example%')->get();

        $found = 0;
        foreach ($scholars as $s) {
            if ($photo = $finder->confident($s->name, $s->orcid, array_filter([$s->links['homepage'] ?? null]), $s->organization, $s->organization_ror)) {
                $s->update(['photo_url' => $photo['url'], 'photo_source' => $photo['source']]);
                $this->line("  {$s->name}: {$photo['label']}");
                $found++;
            }
        }

        $this->info("Found photos for {$found} of {$scholars->count()} scholars. The rest show an avatar.");

        return self::SUCCESS;
    }
}
