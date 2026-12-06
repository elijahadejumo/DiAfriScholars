<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Models\Scholar;

/**
 * Finds people who STUDIED at an African university and now WORK outside
 * Africa, including those who never published from Africa (so OpenAlex
 * affiliation history misses them).
 *
 * 1. OpenAlex lists a country's universities (with ROR IDs), largest first.
 * 2. ORCID search finds records linked to each university by ROR ID.
 * 3. Each candidate's ORCID record must show an African degree AND a current
 *    job outside Africa; only then is a private lead created.
 */
class OrcidAlumniDiscovery
{
    public function __construct(private OrcidClient $orcid, private OpenAlexClient $openAlex, private LeadScorer $scorer) {}

    /**
     * A country's universities with ROR IDs, largest research output first
     * (from OpenAlex), so the biggest alumni bases are searched first.
     *
     * @return list<array{ror: string, name: string, works: int}>
     */
    public function universities(string $country): array
    {
        return Cache::remember('pipeline.universities.'.strtoupper($country), now()->addWeek(), function () use ($country) {
            $response = Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(30)->retry(3, 1500, throw: false)
                ->get('https://api.openalex.org/institutions', array_filter([
                    'filter' => 'country_code:'.strtolower($country).',type:education',
                    'sort' => 'works_count:desc',
                    'select' => 'id,ror,display_name,works_count',
                    'per_page' => 100,
                    'api_key' => config('pipeline.openalex_api_key'),
                ]));

            return collect($response->json('results', []))
                ->filter(fn ($i) => ! empty($i['ror']))
                ->map(fn ($i) => ['ror' => $i['ror'], 'name' => $i['display_name'], 'works' => (int) $i['works_count']])
                ->values()->all();
        });
    }

    /**
     * @return array{institutions: int, candidates: int, checked: int, created: int}
     */
    public function run(string $country, int $maxInstitutions, int $perInstitution, int $limit, ?callable $progress = null): array
    {
        $stats = ['institutions' => 0, 'candidates' => 0, 'checked' => 0, 'created' => 0];

        foreach (array_slice($this->universities($country), 0, $maxInstitutions) as $uni) {
            $stats['institutions']++;

            foreach ($this->search($uni['ror'], $perInstitution) as $candidate) {
                if ($stats['created'] >= $limit) {
                    return $stats;
                }
                $stats['candidates']++;

                // People listed at a single institution have not moved: skip without spending API calls.
                $places = collect($candidate['institution-name'] ?? [])->map(fn ($n) => Str::lower(trim($n)))->unique();
                if ($places->count() < 2 || $this->known($candidate['orcid-id'])) {
                    continue;
                }

                $stats['checked']++;
                if ($this->consider($candidate)) {
                    $stats['created']++;
                }
                usleep(120_000); // polite to ORCID
            }

            $progress && $progress($uni['name'], $stats);
        }

        return $stats;
    }

    /** @return list<array<string, mixed>> */
    private function search(string $ror, int $max): array
    {
        $results = [];
        for ($start = 0; $start < $max; $start += 200) {
            $response = Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(30)->retry(3, 2000, throw: false)
                ->get('https://pub.orcid.org/v3.0/expanded-search/', [
                    'q' => 'ror-org-id:"'.$ror.'"',
                    'rows' => min(200, $max - $start),
                    'start' => $start,
                ]);
            $page = $response->json('expanded-result') ?? [];
            $results = array_merge($results, $page);
            if (count($page) < 200) {
                break;
            }
        }

        return $results;
    }

    private function known(string $orcid): bool
    {
        return Lead::where('orcid', $orcid)->exists()
            || Scholar::where('orcid', $orcid)->exists()
            || Suppression::blocks($orcid, null);
    }

    /** Fetch the ORCID record and create a lead only for "studied in Africa, works outside Africa". */
    private function consider(array $candidate): bool
    {
        $orcid = $candidate['orcid-id'];
        $education = $this->orcid->affiliations($orcid, 'educations') ?? [];
        $employment = $this->orcid->affiliations($orcid, 'employments') ?? [];

        $lead = new Lead(['orcid' => $orcid, 'education' => $education, 'employment' => $employment]);
        $african = $lead->africanEducation();
        $current = $lead->currentEmployment();
        if (! $african || ! $current) {
            return false;
        }
        // Skip jobs that are clearly not research (schools, tutoring), to keep the queue useful.
        if (LeadScorer::researchSignal(['organization' => $current['organization'], 'role' => $current['role']]) < 0) {
            return false;
        }

        // Optional: link to OpenAlex for the profile ID, works count and topics.
        $author = rescue(fn () => $this->openAlex->authors('orcid:'.$orcid, '*', 1)['results'][0] ?? null, null, false);
        $name = trim(($candidate['given-names'] ?? '').' '.($candidate['family-names'] ?? '')) ?: ($author['display_name'] ?? $orcid);

        $lead->fill([
            'source' => 'orcid',
            'source_ref' => $orcid,
            'name' => $name,
            'openalex' => OpenAlexClient::shortId($author['id'] ?? null),
            'current' => array_filter([
                'organization' => $current['organization'],
                'country' => strtoupper((string) $current['country']),
                'role' => $current['role'],
                'unit' => $current['department'],
            ]),
            'african_ties' => array_map(fn ($e) => [
                'institution' => $e['organization'],
                'country' => strtoupper($e['country']),
                'years' => array_values(array_filter([$e['start'], $e['end']])),
                'degree' => $e['role'],
                'source' => 'orcid-education',
            ], $african),
            'fields' => collect($author['topics'] ?? [])->pluck('subfield.display_name')->filter()->unique()->take(5)->values()->all(),
            'works_count' => $author['works_count'] ?? null,
            'enriched_at' => now(),
        ]);
        $lead->score = $this->scorer->score($lead);
        $lead->save();

        return true;
    }
}
