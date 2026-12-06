<?php

namespace Modules\Pipeline\Services;

use Modules\Pipeline\Models\Lead;
use Modules\Scholars\Support\Countries;

/**
 * Orders the review queue. A score is a hint about where to look first,
 * never evidence: a reviewer still checks every record.
 */
class LeadScorer
{
    private const RESEARCH_ORG = '/universit|college|institut|laborator|\\blab\\b|research|istitut|survey|clinic|hospital|medical cent|health system|academy|acad[eé]mie|cnrs|inria|max planck|fraunhofer|nasa|nih\\b|national|agency|observatory|museum|polytechn|école|hochschule|universidad|universit[aà]/i';

    private const RESEARCH_ROLE = '/professor|lecturer|reader|research|scientist|post-?doc|fellow|investigator|engineer|ph\\.?d|doctoral|faculty|scholar|clinician|physician|statistician|analyst/i';

    private const NOT_RESEARCH = '/high school|secondary school|primary school|elementary school|academy for|tutor|preply|church|ministry\\b/i';

    /** -1: clearly not a research job, 0: unknown, 1: looks like research. */
    public static function researchSignal(?array $current): int
    {
        $org = (string) ($current['organization'] ?? '');
        $role = (string) ($current['role'] ?? '');
        if ($org === '' && $role === '') {
            return 0;
        }
        if (preg_match(self::NOT_RESEARCH, $org.' '.$role)) {
            return -1;
        }

        // Anything else is unknown, not negative: many labs, agencies and companies do research.
        return preg_match(self::RESEARCH_ORG, $org) || preg_match(self::RESEARCH_ROLE, $role) ? 1 : 0;
    }

    public function score(Lead $lead): int
    {
        $score = 0;

        $score += match (self::researchSignal($lead->current)) {
            1 => 5,
            -1 => -40,
            default => 0,
        };

        // Strongest signal: a degree from an African institution (ORCID).
        if ($lead->africanEducation()) {
            $score += 50;
        }

        // Submitted links to check.
        if ($lead->role_url) {
            $score += 15;
        }
        if ($lead->tie_url) {
            $score += 15;
        }

        // OpenAlex affiliation history in Africa: more years, and earlier in the career, is stronger.
        $africanYears = collect($lead->african_ties ?? [])->pluck('years')->flatten()->unique();
        $score += min(15, 3 * $africanYears->count());

        $otherYears = collect($lead->raw['affiliations'] ?? [])
            ->reject(fn ($a) => Countries::isAfrican($a['institution']['country_code'] ?? null))
            ->pluck('years')->flatten();
        if ($africanYears->isNotEmpty() && $otherYears->isNotEmpty() && $africanYears->min() < $otherYears->min()) {
            $score += 20; // career started in Africa
        }

        if ($lead->orcid) {
            $score += 5;
        }
        if ($lead->currentEmployment()) {
            $score += 5;
        }

        // Enriched from ORCID, no African education, and only a brief African affiliation: likely a visitor or collaborator.
        if ($lead->enriched_at && $lead->education && ! $lead->africanEducation() && $africanYears->count() <= 1) {
            $score -= 30;
        }

        return max(0, min(100, $score));
    }
}
