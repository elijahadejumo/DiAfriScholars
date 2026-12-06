<?php

namespace Modules\Pipeline\Services;

use Modules\Pipeline\Models\Lead;

/** Adds ORCID education and employment to leads that have an ORCID iD. */
class LeadEnricher
{
    public function __construct(private OrcidClient $orcid, private LeadScorer $scorer) {}

    public function enrich(Lead $lead): void
    {
        if ($lead->orcid) {
            $education = $this->orcid->affiliations($lead->orcid, 'educations');
            $employment = $this->orcid->affiliations($lead->orcid, 'employments');

            if ($education !== null) {
                $lead->education = $education;
            }
            if ($employment !== null) {
                $lead->employment = $employment;
                if ($now = $lead->currentEmployment()) {
                    $lead->current = array_merge($lead->current ?? [], array_filter([
                        'role' => $now['role'],
                        'unit' => $now['department'],
                    ]));
                }
            }
        }

        $lead->enriched_at = now();
        $lead->score = $this->scorer->score($lead);
        $lead->save();
    }
}
