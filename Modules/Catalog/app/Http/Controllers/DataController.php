<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Modules\Catalog\Support\DirectoryStats;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Disciplines;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Open dataset downloads (CC BY 4.0). Exports only fields that are already
 * public on profile pages.
 */
class DataController extends Controller
{
    public function index(DirectoryStats $stats): View
    {
        return view('catalog::pages.data', ['stats' => $stats->all()]);
    }

    public function json(): JsonResponse
    {
        return response()->json([
            'license' => 'CC BY 4.0',
            'attribution' => 'DiAfriScholars contributors',
            'generated' => now()->toIso8601String(),
            'scholars' => Scholar::published()->orderBy('slug')->get()->map($this->record(...)),
        ], options: JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    public function csv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'name', 'track', 'rank', 'organization', 'country', 'unit', 'tie_countries', 'tie_basis', 'disciplines', 'fields', 'orcid', 'openalex', 'homepage', 'last_verified']);

            Scholar::published()->orderBy('slug')->each(function (Scholar $s) use ($out) {
                fputcsv($out, [
                    $s->slug, $s->name, $s->track->value, $s->rank, $s->organization, $s->country, $s->unit,
                    implode(';', $s->tie_countries ?? []), implode(';', $s->tie_basis ?? []), implode(';', array_map(Disciplines::label(...), $s->disciplines ?? [])), implode(';', $s->fields ?? []),
                    $s->orcid, $s->openalex, $s->links['homepage'] ?? null, $s->last_verified->toDateString(),
                ]);
            });

            fclose($out);
        }, 'scholars.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<string, mixed> */
    private function record(Scholar $s): array
    {
        return [
            'id' => $s->slug,
            'name' => ['display' => $s->name, 'alternatives' => $s->name_alternatives ?? []],
            'ids' => ['orcid' => $s->orcid, 'openalex' => $s->openalex, 'wikidata' => $s->wikidata],
            'track' => $s->track->value,
            'rank' => $s->rank,
            'current' => [
                'organization' => $s->organization,
                'ror' => $s->organization_ror,
                'country' => $s->country,
                'unit' => $s->unit,
                'evidence' => $s->current_evidence,
            ],
            'african_tie' => [
                'countries' => $s->tie_countries,
                'basis' => $s->tie_basis,
                'evidence' => $s->tie_evidence,
            ],
            'disciplines' => array_map(Disciplines::label(...), $s->disciplines ?? []),
            'fields' => $s->fields ?? [],
            'education' => $s->education ?? [],
            'open_to' => $s->open_to ?? [],
            'links' => $s->links ?? [],
            'photo' => $s->photo ? ['url' => url($s->photo), 'source' => $s->photo_path ? 'submitted' : $s->photo_source] : null,
            'evidence' => $s->evidence,
            'verification' => [
                'last_verified' => $s->last_verified->toDateString(),
                'method' => $s->verification_method,
            ],
        ];
    }
}
