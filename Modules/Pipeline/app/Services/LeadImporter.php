<?php

namespace Modules\Pipeline\Services;

use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;

/**
 * Turns OpenAlex authors into private leads. A lead is a person worth
 * checking, not a claim about anyone.
 */
class LeadImporter
{
    public function __construct(private OpenAlexClient $openAlex, private LeadScorer $scorer) {}

    /** OpenAlex fields for the social sciences, humanities, economics and business. */
    public const SOCIAL_FIELDS = [12, 14, 18, 20, 32, 33];

    /** @param  list<int>|int|null  $fields  OpenAlex field IDs; empty for all fields */
    public static function filter(array $countries, array|int|null $fields, int $minWorks): string
    {
        $fields = array_filter((array) $fields);

        return collect([
            'affiliations.institution.country_code:'.implode('|', array_map('strtolower', $countries)),
            'last_known_institutions.continent:!africa',
            $fields ? 'topics.field.id:'.implode('|', $fields) : null,
            $minWorks > 0 ? 'works_count:>'.($minWorks - 1) : null,
        ])->filter()->implode(',');
    }

    /**
     * @return array{seen: int, created: int, skipped: int, total: int}
     */
    public function run(array $countries, array|int|null $field, int $minWorks, int $limit, ?callable $progress = null): array
    {
        $filter = self::filter($countries, $field, $minWorks);
        $stats = ['seen' => 0, 'created' => 0, 'skipped' => 0, 'total' => 0];
        $cursor = '*';

        while ($cursor && $stats['seen'] < $limit) {
            $page = $this->openAlex->authors($filter, $cursor, min(200, $limit - $stats['seen']));
            $stats['total'] = $page['count'];

            foreach ($page['results'] as $author) {
                $stats['seen']++;
                $this->import($author) ? $stats['created']++ : $stats['skipped']++;
                if ($stats['seen'] >= $limit) {
                    break;
                }
            }

            $progress && $progress($stats);
            $cursor = $page['results'] ? $page['next_cursor'] : null;
        }

        return $stats;
    }

    /** Create a lead from one OpenAlex author. Returns false when skipped. */
    public function import(array $author): bool
    {
        $openalex = OpenAlexClient::shortId($author['id']);
        $orcid = OpenAlexClient::orcid($author['orcid'] ?? null);

        $known = Lead::where('openalex', $openalex)->orWhere(fn ($q) => $orcid ? $q->where('orcid', $orcid) : $q->whereRaw('1 = 0'))->exists()
            || Scholar::where('openalex', $openalex)->orWhere(fn ($q) => $orcid ? $q->where('orcid', $orcid) : $q->whereRaw('1 = 0'))->exists();

        if ($known || Suppression::blocks($orcid, $openalex)) {
            return false;
        }

        $institutions = collect($author['last_known_institutions'] ?? []);
        $current = $institutions->first(fn ($i) => ! Countries::isAfrican($i['country_code'] ?? null)) ?? $institutions->first();

        $ties = collect($author['affiliations'] ?? [])
            ->filter(fn ($a) => Countries::isAfrican($a['institution']['country_code'] ?? null))
            ->map(fn ($a) => [
                'institution' => $a['institution']['display_name'],
                'country' => strtoupper($a['institution']['country_code']),
                'years' => collect($a['years'] ?? [])->sort()->values()->all(),
                'source' => 'openalex',
            ])->values()->all();

        $fields = collect($author['topics'] ?? [])
            ->pluck('subfield.display_name')->filter()->unique()->take(5)->values()->all();

        $lead = Lead::create([
            'source' => 'openalex',
            'source_ref' => $openalex,
            'name' => $author['display_name'],
            'orcid' => $orcid,
            'openalex' => $openalex,
            'current' => $current ? [
                'organization' => $current['display_name'],
                'ror' => $current['ror'] ?? null,
                'country' => strtoupper($current['country_code'] ?? ''),
            ] : null,
            'african_ties' => $ties,
            'fields' => $fields,
            'works_count' => $author['works_count'] ?? null,
            'raw' => ['affiliations' => $author['affiliations'] ?? [], 'alternatives' => $author['display_name_alternatives'] ?? []],
        ]);

        $lead->update(['score' => $this->scorer->score($lead)]);

        return true;
    }
}
