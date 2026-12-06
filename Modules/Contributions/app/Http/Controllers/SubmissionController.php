<?php

namespace Modules\Contributions\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Modules\Contributions\Http\Requests\SubmissionRequest;
use Modules\Pipeline\Jobs\CheckLeadPages;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\LeadScorer;
use Modules\Pipeline\Services\OpenAlexClient;
use Modules\Pipeline\Services\PhotoUpload;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Disciplines;

class SubmissionController extends Controller
{
    public function create(Request $request): View
    {
        $scholar = $request->filled('scholar')
            ? Scholar::published()->where('slug', $request->string('scholar'))->first()
            : null;

        return view('contributions::form', [
            'scholar' => $scholar,
            'kind' => $scholar ? (in_array($request->input('kind'), ['update', 'remove'], true) ? $request->input('kind') : 'update') : 'add',
        ]);
    }

    public function store(SubmissionRequest $request, LeadScorer $scorer, PhotoUpload $photos): RedirectResponse
    {
        $data = $request->validated();

        // Cleaned (metadata removed) and kept PRIVATE until a maintainer approves it.
        $upload = null;
        if ($request->hasFile('photo_file')) {
            try {
                $upload = $photos->storePending($request->file('photo_file'));
            } catch (\RuntimeException) {
                return back()->withInput()->withErrors(['photo_file' => 'That image could not be read. Please try a different JPG, PNG or WebP file.']);
            }
        }
        $scholar = isset($data['scholar']) ? Scholar::where('slug', $data['scholar'])->first() : null;

        $lead = Lead::create([
            'source' => 'submission',
            'source_ref' => (string) Str::uuid(),
            'kind' => $data['kind'],
            'scholar_id' => $scholar?->id,
            'name' => $data['name'],
            'is_self' => (bool) $data['is_self'],
            'orcid' => $data['orcid'] ?? $scholar?->orcid,
            'openalex' => $data['openalex'] ?? $scholar?->openalex,
            'current' => array_filter([
                'organization' => $data['organization'] ?? null,
                'role' => $data['role'] ?? null,
                'country' => $data['country'] ?? null,
            ]) ?: null,
            'role_url' => $data['role_url'] ?? null,
            'tie_url' => $data['tie_url'] ?? null,
            'tie_country' => $data['tie_country'] ?? null,
            'tie_basis' => $data['tie_basis'] ?? null,
            'photo_url' => $data['photo_url'] ?? null,
            'photo_upload' => $upload,
            'african_ties' => isset($data['tie_country']) ? [['institution' => null, 'country' => $data['tie_country'], 'years' => [], 'source' => 'submission']] : null,
            'fields' => Disciplines::splitFields($data['fields'] ?? '') ?: null,
            'notes' => $data['notes'] ?? null,
            // The person proved this iD is theirs by signing in with ORCID (Connect module).
            'raw' => $this->signedInAs($request, $data) ? ['orcid_signed_in' => true] : null,
        ]);
        $lead->update(['score' => $scorer->score($lead)]);

        // Check that the person's name appears on the submitted pages, after the visitor has their answer.
        if ($lead->role_url || $lead->tie_url) {
            CheckLeadPages::dispatchAfterResponse($lead->id);
        }

        return redirect()->route('contribute.thanks')->with('submitted', $data['kind']);
    }

    /** True when a self-submission's ORCID iD is the one the visitor signed in with. */
    private function signedInAs(Request $request, array $data): bool
    {
        $orcid = $request->session()->get('connect.orcid');

        return $orcid && ($data['is_self'] ?? false) && strtoupper((string) ($data['orcid'] ?? '')) === $orcid;
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('submitted')) {
            return redirect()->route('contribute.form');
        }

        return view('contributions::thanks', ['kind' => $request->session()->get('submitted')]);
    }

    /** "Is this the person?": matches already in the directory first, then OpenAlex. */
    public function lookup(Request $request, OpenAlexClient $openAlex): JsonResponse
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 3) {
            return response()->json(['directory' => [], 'openalex' => []]);
        }

        $directory = Scholar::published()->where('name', 'like', '%'.$q.'%')->orderBy('name')->limit(5)->get()
            ->map(fn (Scholar $s) => ['slug' => $s->slug, 'name' => $s->name, 'hint' => $s->rank.', '.$s->organization]);

        $external = Cache::remember('contrib.lookup.'.md5(Str::lower($q)), now()->addDay(), fn () => $openAlex->autocomplete($q));

        return response()->json(['directory' => $directory, 'openalex' => $external]);
    }
}
