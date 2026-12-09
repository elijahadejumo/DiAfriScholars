<?php

namespace Modules\Admin\Support;

use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\InstitutionDomain;
use Modules\Scholars\Enums\Track;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;

/**
 * Builds the editable draft a reviewer sees: everything the pipeline knows,
 * with suggested evidence rows. The reviewer confirms or corrects each field.
 */
class ProposedRecord
{
    /** @return array<string, mixed> */
    public static function fromLead(Lead $lead): array
    {
        if ($lead->kind !== 'add' && $lead->scholar) {
            $record = self::fromScholar($lead->scholar);
            if ($lead->photo_url) { // a correction that proposes a photo
                $record['photo_url'] = $lead->photo_url;
                $record['photo_source'] = $lead->role_url ?? '';
            }

            return $record;
        }

        $current = $lead->current ?? [];
        $orcidUrl = $lead->orcid ? "https://orcid.org/{$lead->orcid}" : null;
        $openalexUrl = $lead->openalex ? "https://openalex.org/authors/{$lead->openalex}" : null;
        $africanEducation = $lead->africanEducation();
        $today = now()->toDateString();

        $evidence = [];
        if ($lead->role_url) {
            $evidence[] = ['url' => $lead->role_url, 'supports' => 'current role', 'quote' => trim(($current['role'] ?? '').', '.($current['organization'] ?? ''), ', '), 'retrieved' => $today];
        } elseif ($orcidUrl && ($job = $lead->currentEmployment())) {
            $evidence[] = ['url' => $orcidUrl, 'supports' => 'current role', 'quote' => trim(($job['role'] ?? '').', '.$job['organization'], ', '), 'retrieved' => $today];
        } elseif ($openalexUrl && ! empty($current['organization'])) {
            $evidence[] = ['url' => $openalexUrl, 'supports' => 'current role', 'quote' => 'Last known institution: '.$current['organization'], 'retrieved' => $today];
        }

        if ($lead->tie_url) {
            $evidence[] = ['url' => $lead->tie_url, 'supports' => $lead->tie_basis === 'education' ? 'education' : 'african tie', 'quote' => $lead->raw['web_tie']['quote'] ?? '', 'retrieved' => $today];
        }
        foreach ($africanEducation as $e) {
            $evidence[] = ['url' => $orcidUrl, 'supports' => 'education', 'quote' => trim(($e['role'] ?? 'Degree').', '.$e['organization'], ', '), 'retrieved' => $today];
        }
        if (! $lead->tie_url && ! $africanEducation && $openalexUrl) {
            foreach (array_slice(array_values(array_filter($lead->african_ties ?? [], fn ($t) => ! empty($t['institution']) && ($t['source'] ?? 'openalex') === 'openalex')), 0, 2) as $t) {
                $years = $t['years'] ? ' ('.min($t['years']).'–'.max($t['years']).')' : '';
                $evidence[] = ['url' => $openalexUrl, 'supports' => 'african tie', 'quote' => 'Affiliated with '.$t['institution'].$years, 'retrieved' => $today];
            }
        }

        $tieCountries = collect($lead->african_ties ?? [])->pluck('country')
            ->push($lead->tie_country)->filter(fn ($c) => Countries::isAfrican($c))->map(fn ($c) => strtoupper($c))->unique()->values()->all();

        $basis = match (true) {
            (bool) $lead->tie_basis => [$lead->tie_basis],
            (bool) $africanEducation => ['education'],
            default => ['affiliation_history'],
        };

        return [
            'name' => $lead->name,
            'orcid' => $lead->orcid,
            'openalex' => $lead->openalex,
            'track' => self::suggestTrack($current['role'] ?? null)->value,
            'rank' => $current['role'] ?? '',
            'organization' => $current['organization'] ?? '',
            'organization_ror' => $current['ror'] ?? '',
            'country' => $current['country'] ?? '',
            'unit' => $current['unit'] ?? '',
            'tie_countries' => $tieCountries,
            'tie_basis' => $basis,
            'fields' => $lead->fields ?? [],
            'education' => collect($lead->education ?? [])->map(fn ($e) => [
                'degree' => $e['role'] ?? '',
                'institution' => $e['organization'],
                'country' => strtoupper((string) $e['country']),
                'year' => $e['end'] ?? null,
            ])->all(),
            'open_to' => [],
            'homepage' => $lead->raw['homepage'] ?? '',
            'photo_url' => $lead->photo_url ?? '',
            'photo_source' => $lead->photo_url ? ($lead->raw['photo_source'] ?? $lead->role_url ?? '') : '',
            'evidence' => $evidence,
        ];
    }

    /**
     * An empty record for adding a researcher by hand.
     *
     * @return array<string, mixed>
     */
    public static function blank(): array
    {
        $today = now()->toDateString();

        return [
            'name' => '', 'orcid' => '', 'openalex' => '', 'track' => Track::Faculty->value, 'rank' => '',
            'organization' => '', 'organization_ror' => '', 'country' => '', 'unit' => '',
            'tie_countries' => [], 'tie_basis' => [], 'fields' => [], 'education' => [], 'open_to' => [],
            'homepage' => '', 'photo_url' => '', 'photo_source' => '',
            'evidence' => [
                ['url' => '', 'supports' => 'current role', 'quote' => '', 'retrieved' => $today],
                ['url' => '', 'supports' => 'african tie', 'quote' => '', 'retrieved' => $today],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function fromScholar(Scholar $s): array
    {
        return [
            'name' => $s->name,
            'orcid' => $s->orcid,
            'openalex' => $s->openalex,
            'track' => $s->track->value,
            'rank' => $s->rank,
            'organization' => $s->organization,
            'organization_ror' => $s->organization_ror,
            'country' => $s->country,
            'unit' => $s->unit,
            'tie_countries' => $s->tie_countries,
            'tie_basis' => $s->tie_basis,
            'fields' => $s->fields ?? [],
            'education' => $s->education ?? [],
            'open_to' => $s->open_to ?? [],
            'homepage' => $s->links['homepage'] ?? '',
            'photo_url' => $s->photo_url ?? '',
            'photo_source' => $s->photo_source ?? '',
            'evidence' => array_values($s->evidence ?? []),
        ];
    }

    /** A web search for the person's staff page, limited to their institution's site when known. */
    public static function staffSearch(string $name, ?string $organization, ?string $ror): string
    {
        $host = ($organization || $ror) ? rescue(fn () => app(InstitutionDomain::class)->for($ror, $organization), null, false) : null;
        $q = $host ? "site:{$host} \"{$name}\"" : "\"{$name}\" ".($organization ?? '');

        return 'https://duckduckgo.com/?q='.rawurlencode(trim($q));
    }

    public static function suggestTrack(?string $role): Track
    {
        $r = strtolower((string) $role);

        return match (true) {
            (bool) preg_match('/post-?doc|postdoctoral|research fellow/', $r) => Track::Postdoc,
            (bool) preg_match('/ph\.?d|doctoral|graduate (\w+ )?(student|assistant)|teaching assistant|research assistant|candidate/', $r) => Track::Doctoral,
            (bool) preg_match('/professor|lecturer|reader|faculty|dean|chair/', $r) => Track::Faculty,
            (bool) preg_match('/engineer|data scientist|applied scientist|member of technical staff/', $r) => Track::IndustryResearch,
            (bool) preg_match('/scientist|researcher|investigator/', $r) => Track::ResearchScientist,
            default => Track::Faculty,
        };
    }
}
