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
                $organization = $s['organization']['name'] ?? '';
                $out[] = [
                    'role' => $s['role-title'] ?? null,
                    'organization' => $organization,
                    'country' => self::country($s['organization']['address']['country'] ?? null, $organization),
                    'department' => $s['department-name'] ?? null,
                    'start' => $s['start-date']['year']['value'] ?? null,
                    'end' => $s['end-date']['year']['value'] ?? null,
                ];
            }
        }

        return $out;
    }

    /**
     * ORCID users often pick "SZ" (Eswatini) for Switzerland, whose code is CH.
     * Correct it when the institution is plainly Swiss, so it is never read as an African tie.
     */
    public static function country(?string $code, string $organization): ?string
    {
        if ($code === 'SZ' && preg_match('/z(u|ü)rich|\beth\b|epfl|lausanne|gen(e|è)v|\bbern\b|basel|swiss|switzerland|schweiz|suisse|st\.? ?gallen|lugano|fribourg|luzern|lucerne/i', $organization)) {
            return 'CH';
        }

        return $code;
    }
}
