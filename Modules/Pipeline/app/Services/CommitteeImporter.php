<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;

/**
 * Turns conference committee members into PRIVATE leads, but only when an
 * African tie is documented by the person themselves:
 *  - on their ORCID record: an education entry in an African country, or a
 *    first job (earliest employment) in an African country; or, failing that,
 *  - on their own website: a degree or job at an African institution, or being
 *    born or raised in an African country (see HomepageTies).
 * The person is found on ORCID by name AND institution; ambiguous matches are
 * skipped. Appearance, names and photos are never used to decide anything.
 *
 * ORCID's public API has no daily budget, unlike OpenAlex, which is only used
 * afterwards, best effort, to add publication topics to the few real leads.
 */
class CommitteeImporter
{
    private static bool $openAlexRefused = false;

    /** Results that are not worth checking again for a while: nothing on ORCID, or no African tie. */
    private const REMEMBER_DAYS = 180;

    /** @var array<string, list<string>>|null nameKey => institutions of everyone already known */
    private ?array $known = null;

    public function __construct(
        private OrcidClient $orcid,
        private OpenAlexClient $openAlex,
        private LeadScorer $scorer,
        private CommitteeSource $source,
        private HomepageTies $websites,
        private AfricanInstitutions $institutions,
        private PhotoFinder $photos,
    ) {}

    /**
     * @param  array{name: string, affiliation: string, country: string, profile: string, photo: ?string, committee: string, orcid?: ?string}  $member
     * @return array{status: string, detail?: string, lead?: Lead}
     *                                                             status: in_africa | known | checked_before | no_match | no_tie | lead
     */
    public function check(array $member, bool $dryRun = false, bool $recheck = false): array
    {
        $countryCode = CommitteeSource::countryCode($member['country']);
        if (Countries::isAfrican($countryCode) || $this->institutions->find($member['affiliation'])) {
            return ['status' => 'in_africa'];
        }

        // Already a lead, a published scholar or suppressed, matched by name and institution: no lookup needed.
        if ($this->isKnown($member['name'], $member['affiliation'])) {
            return ['status' => 'known'];
        }

        // v2: personal websites are checked too, so people checked before that are checked again.
        $memory = 'committee-check-v2:'.sha1(self::nameKey($member['name']).'|'.self::institutionKey($member['affiliation']));
        if (! $recheck && Cache::has($memory)) {
            return ['status' => 'checked_before'];
        }
        $remember = function (string $status) use ($memory, $dryRun): array {
            if (! $dryRun) {
                Cache::put($memory, $status, now()->addDays(self::REMEMBER_DAYS));
            }

            return ['status' => $status];
        };

        $orcid = ($member['orcid'] ?? null) ?: $this->findOrcid($member);
        if (! $orcid) {
            return $this->fromWebsite($member, null, [], [], $countryCode, $dryRun) ?? $remember('no_match');
        }
        if (Lead::where('orcid', $orcid)->exists() || Scholar::where('orcid', $orcid)->exists()
            || Suppression::blocks($orcid, null, $member['name'], $member['affiliation'])) {
            return ['status' => 'known'];
        }

        $education = $this->orcid->affiliations($orcid, 'educations') ?? [];
        $employment = $this->orcid->affiliations($orcid, 'employments') ?? [];

        // Pages that list no country: an ongoing job in Africa, and none elsewhere, means they work in Africa.
        if (! $countryCode) {
            $ongoing = collect($employment)->filter(fn ($e) => empty($e['end']) && ! empty($e['country']));
            if ($ongoing->isNotEmpty() && $ongoing->every(fn ($e) => Countries::isAfrican($e['country']))) {
                return $remember('in_africa');
            }
        }

        $africanDegree = collect($education)->first(fn ($e) => Countries::isAfrican($e['country'] ?? null));
        $firstJob = collect($employment)->filter(fn ($e) => $e['start'])->sortBy('start')->first();
        $firstJobInAfrica = $firstJob && Countries::isAfrican($firstJob['country'] ?? null) ? $firstJob : null;

        if (! $africanDegree && ! $firstJobInAfrica) {
            return $this->fromWebsite($member, $orcid, $education, $employment, $countryCode, $dryRun) ?? $remember('no_tie');
        }

        $detail = $africanDegree
            ? trim(($africanDegree['role'] ?? 'Degree').', '.$africanDegree['organization'].', '.Countries::name($africanDegree['country']))
            : 'First job: '.$firstJobInAfrica['organization'].', '.Countries::name($firstJobInAfrica['country']);

        if ($dryRun) {
            return ['status' => 'lead', 'detail' => $detail];
        }

        $lead = $this->createLead($member, $orcid, $countryCode, $education, $employment);
        $this->known[self::nameKey($member['name'])][] = $member['affiliation'];

        return ['status' => 'lead', 'detail' => $detail, 'lead' => $lead];
    }

    /**
     * A lead from a tie stated on the person's own website, or null when there is none.
     *
     * @return array{status: string, detail?: string, lead?: Lead}|null
     */
    private function fromWebsite(array $member, ?string $orcid, array $education, array $employment, ?string $countryCode, bool $dryRun): ?array
    {
        $urls = array_filter([
            str_contains($member['profile'], '/profile/') ? $this->source->homepage($member['profile']) : null,
            ...($orcid ? $this->photos->orcidPages($orcid) : []),
        ]);
        $tie = $urls ? $this->websites->find($member['name'], array_values($urls)) : null;
        if (! $tie) {
            return null;
        }

        $detail = 'Website: '.$tie['quote'].' ('.trim(($tie['institution'] ? $tie['institution'].', ' : '').Countries::name($tie['country'])).')';
        if ($dryRun) {
            return ['status' => 'lead', 'detail' => $detail];
        }

        $lead = $this->createLead($member, $orcid, $countryCode, $education, $employment, $tie);
        $this->known[self::nameKey($member['name'])][] = $member['affiliation'];

        return ['status' => 'lead', 'detail' => $detail, 'lead' => $lead];
    }

    /** Is this person already a lead, a published scholar or on the suppression list? */
    public function isKnown(string $name, string $affiliation): bool
    {
        if ($this->known === null) {
            $this->known = [];
            $add = function (?string $name, ?string $organization): void {
                if ($name && $organization) {
                    $this->known[self::nameKey($name)][] = $organization;
                }
            };
            Scholar::query()->select(['name', 'organization'])->each(fn ($s) => $add($s->name, $s->organization));
            Lead::query()->select(['name', 'current'])->each(fn ($l) => $add($l->name, $l->current['organization'] ?? null));
            Suppression::query()->select(['name', 'organization'])->each(fn ($x) => $add($x->name, $x->organization));
        }

        return collect($this->known[self::nameKey($name)] ?? [])->contains(fn ($org) => self::sameInstitution($org, $affiliation));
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

    /** @param  array{url: string, quote: string, context: string, country: string, institution: ?string, basis: string}|null  $webTie */
    private function createLead(array $member, ?string $orcid, ?string $countryCode, array $education, array $employment, ?array $webTie = null): Lead
    {
        $lead = new Lead(['orcid' => $orcid, 'education' => $education, 'employment' => $employment]);
        $current = $lead->currentEmployment();

        // Optional: publication topics and the OpenAlex profile. After one refusal (daily budget
        // used up) it is skipped for the rest of the run instead of waiting on retries.
        $author = null;
        if ($orcid && ! self::$openAlexRefused) {
            $author = rescue(fn () => $this->openAlex->authors('orcid:'.$orcid, '*', 1)['results'][0] ?? null, function () {
                self::$openAlexRefused = true;

                return null;
            }, false);
        }
        $homepage = str_contains($member['profile'], '/profile/') ? $this->source->homepage($member['profile']) : null;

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
                ])
                ->when($webTie, fn ($ties) => $ties->push(['institution' => $webTie['institution'], 'country' => $webTie['country'], 'years' => [], 'source' => 'website']))
                ->values()->all(),
            'tie_url' => $webTie['url'] ?? null,
            'tie_country' => $webTie['country'] ?? null,
            'tie_basis' => $webTie['basis'] ?? null,
            'fields' => collect($author['topics'] ?? [])->pluck('subfield.display_name')->filter()->unique()->take(5)->values()->all(),
            'works_count' => $author['works_count'] ?? null,
            'photo_url' => $member['photo'],
            'notes' => "{$member['committee']}: ".trim("{$member['affiliation']}, {$member['country']}", ', ').".\nCommittee page: {$member['profile']}"
                .($webTie ? "\nOn their website ({$webTie['url']}): “{$webTie['context']}”" : ''),
            'raw' => array_filter([
                'committee' => $member,
                'homepage' => $homepage,
                'web_tie' => $webTie,
                'photo_source' => $member['photo'] ? preg_replace('/#.*$/', '', $member['profile']) : null,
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
        [$a, $b] = [self::institutionKey($a), self::institutionKey($b)];
        if ($a === '' || $b === '') {
            return false;
        }
        if ($a === $b || (strlen($a) >= 8 && str_contains($b, $a)) || (strlen($b) >= 8 && str_contains($a, $b))) {
            return true;
        }
        similar_text($a, $b, $percent);

        return $percent >= 88;
    }

    /** Institution names compared loosely, for remembering who was checked. */
    public static function institutionKey(string $name): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]/', ' ', Str::lower(Str::ascii(preg_replace('/^the\s+/i', '', $name))))));
    }

    /** Escape Solr query syntax in a value placed inside quotes. */
    private static function escape(string $value): string
    {
        return str_replace(['\\', '"'], ['\\\\', '\\"'], $value);
    }
}
