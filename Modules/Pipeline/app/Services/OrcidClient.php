<?php

namespace Modules\Pipeline\Services;

use Illuminate\Support\Facades\Http;

/** ORCID public API (read-only, no credentials): education and employment history. */
class OrcidClient
{
    /** @return list<array{role: ?string, organization: string, country: ?string, department: ?string, start: ?string, end: ?string}>|null */
    public function affiliations(string $orcid, string $section): ?array
    {
        $response = Http::withUserAgent(config('pipeline.user_agent'))
            ->acceptJson()
            ->timeout(20)
            ->retry(3, 1500, throw: false)
            ->get("https://pub.orcid.org/v3.0/{$orcid}/{$section}");

        if (! $response->successful()) {
            return null;
        }

        $out = [];
        foreach ($response->json('affiliation-group', []) as $group) {
            foreach ($group['summaries'] ?? [] as $summary) {
                $s = reset($summary);
                $out[] = [
                    'role' => $s['role-title'] ?? null,
                    'organization' => $s['organization']['name'] ?? '',
                    'country' => $s['organization']['address']['country'] ?? null,
                    'department' => $s['department-name'] ?? null,
                    'start' => $s['start-date']['year']['value'] ?? null,
                    'end' => $s['end-date']['year']['value'] ?? null,
                ];
            }
        }

        return $out;
    }
}
