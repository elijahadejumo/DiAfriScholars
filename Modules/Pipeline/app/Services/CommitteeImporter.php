<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;

/**
 * Turns conference committee members into PRIVATE leads, but only when their
 * own ORCID record documents an African tie:
 *  - an education entry at an institution in an African country, or
 *  - a first job (earliest employment) in an African country.
 * The person is found on ORCID by name AND institution; ambiguous matches are
 * skipped. Appearance, names and photos are never used to decide anything.
 *
 * ORCID's public API has no daily budget, unlike OpenAlex, which is only used
 * afterwards, best effort, to add publication topics to the few real leads.
 */
class CommitteeImporter
{
    private static bool $openAlexRefused = false;

    public function __construct(
        private OrcidClient $orcid,
        private OpenAlexClient $openAlex,
        private LeadScorer $scorer,
        private CommitteeSource $source,
    ) {}

    /**
     * @param  array{name: string, affiliation: string, country: string, profile: string, photo: ?string, committee: string}  $member
     * @return array{status: string, detail?: string, lead?: Lead}
     *                                                             status: in_africa | no_match | known | no_tie | lead
     */
    public function check(array $member, bool $dryRun = false): array
    {
        $countryCode = $this->countryCode($member['country']);
        if (Countries::isAfrican($countryCode)) {
            return ['status' => 'in_africa'];
        }

        $orcid = $this->findOrcid($member);
        if (! $orcid) {
            return ['status' => 'no_match'];
        }
        if (Lead::where('orcid', $orcid)->exists() || Scholar::where('orcid', $orcid)->exists()
            || Suppression::blocks($orcid, null, $member['name'], $member['affiliation'])) {
            return ['status' => 'known'];
        }

        $education = $this->orcid->affiliations($orcid, 'educations') ?? [];
        $employment = $this->orcid->affiliations($orcid, 'employments') ?? [];
        $africanDegree = collect($education)->first(fn ($e) => Countries::isAfrican($e['country'] ?? null));
        $firstJob = collect($employment)->filter(fn ($e) => $e['start'])->sortBy('start')->first();
        $firstJobInAfrica = $firstJob && Countries::isAfrican($firstJob['country'] ?? null) ? $firstJob : null;

        if (! $africanDegree && ! $firstJobInAfrica) {
            return ['status' => 'no_tie'];
        }

        $detail = $africanDegree
            ? trim(($africanDegree['role'] ?? 'Degree').', '.$africanDegree['organization'].', '.Countries::name($africanDegree['country']))
            : 'First job: '.$firstJobInAfrica['organization'].', '.Countries::name($firstJobInAfrica['country']);

        if ($dryRun) {
            return ['status' => 'lead', 'detail' => $detail];
        }

        return ['status' => 'lead', 'detail' => $detail, 'lead' => $this->createLead($member, $orcid, $countryCode, $education, $employment)];
    }

    /** The ORCID iD of the one person with this name at this institution, or null. */
    public function findOrcid(array $member): ?string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/\s+/', ' ', $member['name']))) ?: [];
        if (count($parts) < 2 || $member['affiliation'] === '') {
            return null;
        }

        // "Davide Di Ruscio": try "Davide" + "Di Ruscio", then "Davide Di" + "Ruscio".
        $splits = array_unique([
            [$parts[0], implode(' ', array_slice($parts, 1))],
            [implode(' ', array_slice($parts, 0, -1)), end($parts)],
        ], SORT_REGULAR);

        foreach ($splits as [$given, $family]) {
            $found = $this->orcidSearch($given, $family, $member['affiliation']);
            if ($found === null) {
                continue;
            }

            // Only accept a single, consistent match: same surname, and the institution on record.
            $hits = collect($found)->filter(fn ($r) => self::nameKey(($r['given-names'] ?? '').' '.($r['family-names'] ?? '')) === self::nameKey($member['name'])
                && collect($r['institution-name'] ?? [])->contains(fn ($i) => self::sameInstitution((string) $i, $member['affiliation'])));

            if ($hits->count() === 1) {
                return $hits->first()['orcid-id'];
            }
            if ($hits->count() > 1) {
                return null;   // two people with the same name at the same place: let a human decide
            }
        }

        return null;
    }

    /** @return list<array<string, mixed>>|null */
    private function orcidSearch(string $given, string $family, string $affiliation): ?array
    {
        $q = sprintf('given-names:"%s" AND family-name:"%s" AND affiliation-org-name:"%s"',
            self::escape($given), self::escape($family), self::escape($affiliation));

        $response = Http::withUserAgent(config('pipeline.user_agent'))->acceptJson()->timeout(20)->retry(3, 1500, throw: false)
            ->get('https://pub.orcid.org/v3.0/expanded-search/', ['q' => $q, 'rows' => 5]);

        return $response->successful() ? ($response->json('expanded-result') ?? []) : null;
    }

    private function createLead(array $member, string $orcid, ?string $countryCode, array $education, array $employment): Lead
    {
        $lead = new Lead(['orcid' => $orcid, 'education' => $education, 'employment' => $employment]);
        $current = $lead->currentEmployment();

        // Optional: publication topics and the OpenAlex profile. After one refusal (daily budget
        // used up) it is skipped for the rest of the run instead of waiting on retries.
        $author = null;
        if (! self::$openAlexRefused) {
            $author = rescue(fn () => $this->openAlex->authors('orcid:'.$orcid, '*', 1)['results'][0] ?? null, function () {
                self::$openAlexRefused = true;

                return null;
            }, false);
        }
        $homepage = $this->source->homepage($member['profile']);

        $lead->fill([
            'source' => 'committee',
            'source_ref' => $member['profile'],
            'name' => $member['name'],
            'openalex' => OpenAlexClient::shortId($author['id'] ?? null),
            'current' => array_filter([
                'organization' => $member['affiliation'],
                // The committee page's country, or the current job on ORCID when the page leaves it blank.
                'country' => $countryCode ?? (isset($current['country']) ? strtoupper($current['country']) : null),
                'role' => $current['role'] ?? null,
                'unit' => $current['department'] ?? null,
            ]),
            'african_ties' => collect($education)->merge($employment)
                ->filter(fn ($e) => Countries::isAfrican($e['country'] ?? null))
                ->map(fn ($e) => [
                    'institution' => $e['organization'],
                    'country' => strtoupper($e['country']),
                    'years' => array_values(array_filter([$e['start'], $e['end']])),
                    'source' => 'orcid',
                ])->values()->all(),
            'fields' => collect($author['topics'] ?? [])->pluck('subfield.display_name')->filter()->unique()->take(5)->values()->all(),
            'works_count' => $author['works_count'] ?? null,
            'photo_url' => $member['photo'],
            'notes' => "{$member['committee']}: {$member['affiliation']}, {$member['country']}.\nCommittee profile: {$member['profile']}",
            'raw' => array_filter([
                'committee' => $member,
                'homepage' => $homepage,
                'photo_source' => $member['photo'] ? $member['profile'] : null,
            ]),
            'enriched_at' => now(),
        ]);
        $lead->score = $this->scorer->score($lead);
        $lead->save();

        return $lead;
    }

    /** "Ada B. Okafor" and "Ada Okafor" compare equal: first name + surname, no accents or punctuation. */
    public static function nameKey(string $name): string
    {
        $parts = preg_split('/\s+/', trim(preg_replace('/[^a-z\s-]/', '', Str::lower(Str::ascii($name))))) ?: [];

        return ($parts[0] ?? '').' '.(end($parts) ?: '');
    }

    public static function sameInstitution(string $a, string $b): bool
    {
        $norm = fn ($s) => trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]/', ' ', Str::lower(Str::ascii(preg_replace('/^the\s+/i', '', $s))))));
        [$a, $b] = [$norm($a), $norm($b)];
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b || (strlen($a) >= 8 && str_contains($b, $a)) || (strlen($b) >= 8 && str_contains($a, $b))) {
            return true;
        }
        similar_text($a, $b, $percent);

        return $percent >= 88;
    }

    /** Escape Solr query syntax in a value placed inside quotes. */
    private static function escape(string $value): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }

    private function countryCode(string $name): ?string
    {
        static $byName = null;
        $byName ??= array_change_key_case(array_flip(Countries::all()), CASE_LOWER);

        return $byName[Str::lower(trim($name))] ?? null;
    }
}
