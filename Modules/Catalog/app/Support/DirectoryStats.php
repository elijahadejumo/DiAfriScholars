<?php

namespace Modules\Catalog\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Scholars\Enums\OpenTo;
use Modules\Scholars\Enums\Track;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;

/**
 * Headline counts and facet counts for the public catalog.
 * Cached, and keyed on the data's own fingerprint so any change refreshes it.
 */
class DirectoryStats
{
    /** Bump when the shape of the computed stats changes, to drop stale caches. */
    private const VERSION = 4;

    /** @return array<string, mixed> */
    public function all(): array
    {
        $fingerprint = Scholar::published()->selectRaw('count(*) as c, max(updated_at) as u')->first();
        $key = 'catalog.stats.v'.self::VERSION.'.'.md5($fingerprint->c.'|'.$fingerprint->u);

        return Cache::remember($key, now()->addHour(), fn () => $this->compute());
    }

    /** @return array<string, mixed> */
    private function compute(): array
    {
        $rows = Scholar::published()->get(['id', 'track', 'organization', 'country', 'tie_countries', 'education_countries', 'fields', 'disciplines', 'open_to']);

        $tally = fn (Collection $values) => $values->countBy()->sortDesc()->all();

        return [
            'scholars' => $rows->count(),
            'organizations' => $rows->pluck('organization')->unique()->count(),
            'host_countries' => $tally($rows->pluck('country')),
            'tie_countries' => $tally($rows->pluck('tie_countries')->flatten()),
            'fields' => $tally($rows->pluck('fields')->flatten()),
            'disciplines' => $tally($rows->pluck('disciplines')->flatten()),
            'studied_countries' => $tally($rows->pluck('education_countries')->flatten()->filter(fn ($c) => Countries::isAfrican($c))),
            // "NG>US" => count: from African-tie country to the country where the person works.
            'flows' => $tally($rows->flatMap(fn ($r) => collect($r->tie_countries)->map(fn ($t) => "{$t}>{$r->country}"))),
            'tracks' => collect(Track::cases())
                ->mapWithKeys(fn (Track $t) => [$t->value => $rows->where('track', $t)->count()])
                ->all(),
            'open_to' => collect(OpenTo::cases())
                ->mapWithKeys(fn (OpenTo $o) => [$o->value => $rows->filter(fn ($r) => in_array($o->value, $r->open_to ?? [], true))->count()])
                ->all(),
        ];
    }
}
