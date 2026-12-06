<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Pipeline\Services\PhotoFinder;

/** Suggests photo links for the reviewer. Admin only; nothing is downloaded or stored. */
class PhotoCandidatesController extends Controller
{
    public function __invoke(Request $request, PhotoFinder $finder): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'orcid' => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
            'pages' => ['array', 'max:5'],
            'pages.*' => ['nullable', 'url:http,https', 'max:2048'],
            'organization' => ['nullable', 'string', 'max:200'],
            'ror' => ['nullable', 'string', 'max:200'],
        ]);

        // ORCID and OpenAlex profile pages never carry photos; skip them.
        $pages = collect($data['pages'] ?? [])->filter()
            ->reject(fn ($u) => preg_match('#^https?://(www\.)?(orcid\.org|openalex\.org)/#i', $u))
            ->values()->all();

        return response()->json(['candidates' => $finder->candidates($data['name'], $data['orcid'] ?? null, $pages, $data['organization'] ?? null, $data['ror'] ?? null)]);
    }
}
