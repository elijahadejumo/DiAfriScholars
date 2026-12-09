<?php

namespace Modules\Contributions\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Modules\Pipeline\Services\AfricanInstitutions;
use Modules\Pipeline\Services\CommitteeImporter;
use Modules\Pipeline\Services\OpenAlexClient;
use Modules\Pipeline\Services\OrcidClient;
use Modules\Scholars\Support\Countries;

/**
 * Looks up a person who is joining in public research records, so they only
 * confirm their African ties instead of typing them:
 *  - their own ORCID record, when they signed in with ORCID;
 *  - otherwise, records with the same name on ORCID (any affiliation at an
 *    African institution) and OpenAlex (publication affiliations in Africa).
 * A name can belong to several people: the person picks the record that is
 * theirs, and a maintainer still reviews it.
 */
class TieFinder
{
    private const MAX_RECORDS = 4;

    public function __construct(
        private OrcidClient $orcid,
        private OpenAlexClient $openAlex,
        private AfricanInstitutions $institutions,
    ) {}

    /**
     * The person's own ORCID record, with or without African ties.
     *
     * @return array<string, mixed>
     */
    public function fromOrcid(string $orcid, string $name): array
    {
        $record = $this->orcidRecord($orcid, $name);
        $record['signed_in'] = true;

        $author = rescue(fn () => $this->openAlex->authors('orcid:'.$orcid, '*', 1)['results'][0] ?? null, null, false);

        return $author ? $this->merge($record, $this->openAlexRecord($author)) : $record;
    }

    /**
     * Records with this name that show an African tie, strongest first.
     *
     * @return list<array<string, mixed>>
     */
    public function byName(string $name): array
    {
        $key = CommitteeImporter::nameKey($name);
        $records = [];

        foreach (rescue(fn () => $this->openAlex->search($name, 8), [], false) as $author) {
            $names = [$author['display_name'] ?? '', ...($author['display_name_alternatives'] ?? [])];
            if (collect($names)->contains(fn ($n) => CommitteeImporter::nameKey((string) $n) === $key)) {
                $record = $this->openAlexRecord($author);
                $records[$record['key']] = $record;
            }
        }

        // ORCID records list every institution's name: check them against the African institutions list.
        foreach ($this->orcidSearch($name) as $hit) {
            $orcid = $hit['orcid-id'] ?? null;
            $matches = CommitteeImporter::nameKey(($hit['given-names'] ?? '').' '.($hit['family-names'] ?? '')) === $key;
            $african = collect($hit['institution-name'] ?? [])->contains(fn ($i) => $this->institutions->find((string) $i));
            if ($orcid && $matches && $african && ! isset($records['orcid:'.$orcid])) {
                $records['orcid:'.$orcid] = ['key' => 'orcid:'.$orcid, 'orcid' => $orcid];
            }
        }

        // Full ORCID history for the records that have an iD.
        $out = [];
        foreach (array_slice($records, 0, self::MAX_RECORDS * 2) as $record) {
            if (! empty($record['orcid'])) {
                $record = $this->merge($this->orcidRecord($record['orcid'], $name), $record);
            }
            if ($record['ties']) {
                $out[] = $record;
            }
        }

        return collect($out)
            ->sortByDesc(fn ($r) => collect($r['ties'])->contains('kind', 'education') ? 2 : 1)
            ->take(self::MAX_RECORDS)->values()->all();
    }

    /** @return array<string, mixed> */
    private function orcidRecord(string $orcid, string $name): array
    {
        $education = $this->orcid->affiliations($orcid, 'educations') ?? [];
        $employment = $this->orcid->affiliations($orcid, 'employments') ?? [];

        $ties = collect($education)->map(fn ($e) => $e + ['kind' => 'education'])
            ->merge(collect($employment)->map(fn ($e) => $e + ['kind' => 'work']))
            ->filter(fn ($e) => Countries::isAfrican($e['country'] ?? null))
            ->map(fn ($e) => [
                'institution' => $e['organization'],
                'country' => strtoupper($e['country']),
                'role' => $e['role'],
                'years' => array_values(array_filter([$e['start'], $e['end']])),
                'kind' => $e['kind'],
                'source' => 'orcid',
            ])->values()->all();

        $job = collect($employment)->first(fn ($e) => empty($e['end']) && ! empty($e['country']) && ! Countries::isAfrican($e['country']));

        return [
            'key' => 'orcid:'.$orcid,
            'name' => $name,
            'orcid' => $orcid,
            'openalex' => null,
            'current' => $job ? ['organization' => $job['organization'], 'country' => strtoupper($job['country']), 'role' => $job['role']] : null,
            'ties' => $ties,
            'education' => $education,
            'employment' => $employment,
            'fields' => [],
        ];
    }

    /** @return array<string, mixed> */
    private function openAlexRecord(array $author): array
    {
        $orcid = OpenAlexClient::orcid($author['orcid'] ?? null);
        $institutions = collect($author['last_known_institutions'] ?? []);
        $current = $institutions->first(fn ($i) => ! Countries::isAfrican($i['country_code'] ?? null));

        return [
            'key' => $orcid ? 'orcid:'.$orcid : 'openalex:'.OpenAlexClient::shortId($author['id'] ?? null),
            'name' => $author['display_name'] ?? '',
            'orcid' => $orcid,
            'openalex' => OpenAlexClient::shortId($author['id'] ?? null),
            'current' => $current ? ['organization' => $current['display_name'], 'country' => strtoupper((string) $current['country_code']), 'role' => null] : null,
            'ties' => collect($author['affiliations'] ?? [])
                ->filter(fn ($a) => Countries::isAfrican($a['institution']['country_code'] ?? null))
                ->map(fn ($a) => [
                    'institution' => $a['institution']['display_name'],
                    'country' => strtoupper($a['institution']['country_code']),
                    'role' => null,
                    'years' => collect($a['years'] ?? [])->sort()->values()->all(),
                    'kind' => 'publications',
                    'source' => 'openalex',
                ])->values()->all(),
            'education' => [],
            'employment' => [],
            'fields' => collect($author['topics'] ?? [])->pluck('subfield.display_name')->filter()->unique()->take(5)->values()->all(),
            'works' => $author['works_count'] ?? null,
        ];
    }

    /**
     * ORCID data wins where it exists; OpenAlex adds its iD, topics and any tie ORCID lacks.
     *
     * @return array<string, mixed>
     */
    private function merge(array $orcid, array $openAlex): array
    {
        $seen = collect($orcid['ties'] ?? [])->pluck('institution')->map(fn ($i) => AfricanInstitutions::normalize((string) $i));
        $extra = collect($openAlex['ties'] ?? [])->reject(fn ($t) => $seen->contains(AfricanInstitutions::normalize((string) $t['institution'])));

        return array_merge($openAlex, $orcid, [
            'openalex' => $openAlex['openalex'] ?? null,
            'current' => ($orcid['current'] ?? null) ?: ($openAlex['current'] ?? null),
            'ties' => [...($orcid['ties'] ?? []), ...$extra->values()->all()],
            'fields' => $openAlex['fields'] ?? [],
            'works' => $openAlex['works'] ?? null,
        ]);
    }

    /** @return Collection<int, array<string, mixed>> */
    private function orcidSearch(string $name): Collection
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        if (count($parts) < 2) {
            return collect();
        }
        $given = implode(' ', array_slice($parts, 0, -1));
        $family = end($parts);
        $q = sprintf('given-names:"%s" AND family-name:"%s"', addcslashes($given, '"\\'), addcslashes($family, '"\\'));

        $response = rescue(fn () => Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(15)
            ->get('https://pub.orcid.org/v3.0/expanded-search/', ['q' => $q, 'rows' => 25]), null, false);

        return collect($response?->successful() ? ($response->json('expanded-result') ?? []) : []);
    }
}
