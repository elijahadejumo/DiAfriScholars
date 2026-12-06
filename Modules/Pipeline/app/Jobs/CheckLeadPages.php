<?php

namespace Modules\Pipeline\Jobs;

use Illuminate\Foundation\Bus\Dispatchable;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\LeadScorer;
use Modules\Pipeline\Services\PageCheck;

/** Fetch the links on a submitted lead and record whether the person's name appears on them. */
class CheckLeadPages
{
    use Dispatchable;

    public function __construct(public int $leadId) {}

    public function handle(PageCheck $check, LeadScorer $scorer): void
    {
        $lead = Lead::find($this->leadId);
        if (! $lead) {
            return;
        }

        $checks = [];
        foreach (['role' => $lead->role_url, 'tie' => $lead->tie_url] as $key => $url) {
            if ($url) {
                $checks[$key] = $check->check($url, $lead->name);
            }
        }

        $lead->checks = $checks;
        $lead->score = $scorer->score($lead) + collect($checks)->where('name_found', true)->count() * 10;
        $lead->save();
    }
}
