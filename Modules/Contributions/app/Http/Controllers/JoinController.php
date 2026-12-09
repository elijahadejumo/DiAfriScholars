<?php

namespace Modules\Contributions\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Connect\Services\OrcidSignIn;
use Modules\Contributions\Http\Requests\JoinRequest;
use Modules\Contributions\Services\LinkedInSignIn;
use Modules\Contributions\Services\TieFinder;
use Modules\Pipeline\Jobs\CheckLeadPages;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\AfricanInstitutions;
use Modules\Pipeline\Services\LeadScorer;
use Modules\Pipeline\Services\PhotoUpload;
use Modules\Scholars\Enums\TieBasis;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;
use Modules\Scholars\Support\Disciplines;
use Throwable;

/**
 * "Join DiAfriScholars": a researcher signs in with LinkedIn or ORCID, we look
 * up their African ties in public research records, and they confirm or add
 * them. The result goes to the PRIVATE review queue like any submission.
 */
class JoinController extends Controller
{
    public function __construct(private LinkedInSignIn $linkedIn, private OrcidSignIn $orcid) {}

    public function start(Request $request): View|RedirectResponse
    {
        if ($this->identity($request)) {
            return redirect()->route('join.me');
        }

        return view('contributions::join.start', [
            'linkedIn' => $this->linkedIn->configured(),
            'orcid' => $this->orcid->configured(),
        ]);
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->linkedIn->configured()) {
            return redirect()->route('join.start');
        }

        $state = Str::random(40);
        $request->session()->put('join.state', $state);

        return redirect()->away($this->linkedIn->authorizeUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        $state = $request->session()->pull('join.state');

        if (! $this->linkedIn->configured()) {
            return redirect()->route('join.start');
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('join.start')->with('status', 'Sign-in was cancelled. Nothing was changed.');
        }
        if (! is_string($state) || ! hash_equals($state, (string) $request->query('state'))) {
            return redirect()->route('join.start')->with('status', 'That sign-in link had expired. Please try again.');
        }

        try {
            $person = $this->linkedIn->exchange((string) $request->query('code'));
        } catch (Throwable) {
            return redirect()->route('join.start')->with('status', 'LinkedIn could not confirm the sign-in. Please try again.');
        }

        $request->session()->regenerate();
        $request->session()->put('join.linkedin', $person);
        $request->session()->forget('join.records');

        return redirect()->route('join.me');
    }

    public function show(Request $request, TieFinder $finder): View|RedirectResponse
    {
        $identity = $this->identity($request);
        if (! $identity) {
            return redirect()->route('join.start');
        }

        $records = $this->records($request, $identity, $finder);
        $orcids = collect($records)->pluck('orcid')->push($identity['orcid'])->filter()->unique();
        $listed = Scholar::published()->where(fn ($q) => $q->whereIn('orcid', $orcids)->orWhere('name', $identity['name']))->first();

        return view('contributions::join.me', [
            'identity' => $identity,
            'records' => $records,
            'listed' => $listed,
            'best' => $records[0] ?? null,
        ]);
    }

    public function store(JoinRequest $request, LeadScorer $scorer, PhotoUpload $photos): RedirectResponse
    {
        $identity = $this->identity($request);
        if (! $identity) {
            return redirect()->route('join.start');
        }
        $data = $request->validated();
        $record = collect($request->session()->get('join.records.list', []))->firstWhere('key', $data['record'] ?? null);
        $linkedInId = $identity['sub'] ? hash('sha256', $identity['sub']) : null;

        // Pressing submit twice, or coming back later: one open entry per LinkedIn account.
        if ($linkedInId && Lead::open()->where('raw->linkedin_id', $linkedInId)->exists()) {
            return $this->finish($request);
        }

        $upload = null;
        $photoSource = null;
        try {
            if ($request->hasFile('photo_file')) {
                $upload = $photos->storePending($request->file('photo_file'));
                $photoSource = 'Uploaded by the person';
            } elseif (($data['use_photo'] ?? false) && $identity['picture']) {
                $image = Http::timeout(10)->get($identity['picture']);
                if ($image->successful() && strlen($image->body()) <= 5 * 1024 * 1024) {
                    $upload = $photos->storePendingBytes($image->body());
                    $photoSource = 'Their LinkedIn photo, shared by them';
                }
            }
        } catch (Throwable) {
            if ($request->hasFile('photo_file')) {
                return back()->withInput()->withErrors(['photo_file' => 'That image could not be read. Please try a different JPG, PNG or WebP file.']);
            }
        }

        $ties = collect($record['ties'] ?? []);
        if (! empty($data['tie_country'])) {
            $ties->push([
                'institution' => $data['tie_institution'] ?? null,
                'country' => $data['tie_country'],
                'role' => null,
                'years' => [],
                'kind' => $data['tie_basis'],
                'source' => 'self',
            ]);
        }
        $africanEducation = $ties->contains(fn ($t) => $t['source'] === 'orcid' && $t['kind'] === 'education');
        $orcid = $record['orcid'] ?? $identity['orcid'];

        $lead = Lead::create([
            'source' => 'submission',
            'source_ref' => (string) Str::uuid(),
            'kind' => 'add',
            'name' => $data['name'],
            'is_self' => true,
            'orcid' => $orcid,
            'openalex' => $record['openalex'] ?? null,
            'current' => array_filter([
                'organization' => $data['organization'],
                'role' => $data['role'],
                'country' => $data['country'],
            ]),
            'role_url' => $data['role_url'] ?? null,
            'tie_url' => $data['tie_url'] ?? null,
            'tie_country' => $data['tie_country'] ?? $ties->first()['country'] ?? null,
            // A stated tie keeps its kind; a confirmed publication record is the person's own statement.
            'tie_basis' => $data['tie_basis'] ?? ($africanEducation ? null : TieBasis::SelfDeclared->value),
            'education' => ($record['education'] ?? []) ?: null,
            'employment' => ($record['employment'] ?? []) ?: null,
            'african_ties' => $ties->map(fn ($t) => ['institution' => $t['institution'], 'country' => $t['country'], 'years' => $t['years'], 'source' => $t['source'], 'kind' => $t['kind']])->values()->all(),
            'fields' => Disciplines::splitFields($data['fields'] ?? '') ?: (($record['fields'] ?? []) ?: null),
            'photo_upload' => $upload,
            'notes' => $data['notes'] ?? null,
            'raw' => array_filter([
                'joined_with' => $identity['via'],
                'linkedin_id' => $linkedInId,
                'email_domain' => $identity['email_domain'],
                // The person proved this iD is theirs by signing in with ORCID.
                'orcid_signed_in' => $identity['orcid'] && $orcid === $identity['orcid'],
                'matched_record' => $record['key'] ?? null,
                'photo_source' => $photoSource,
            ]),
        ]);
        $lead->update(['score' => $scorer->score($lead)]);

        if ($lead->role_url || $lead->tie_url) {
            CheckLeadPages::dispatchAfterResponse($lead->id);
        }

        return $this->finish($request);
    }

    public function signOut(Request $request): RedirectResponse
    {
        $request->session()->forget(['join.linkedin', 'join.records', 'connect.orcid', 'connect.name']);
        $request->session()->regenerateToken();

        return redirect()->route('join.start')->with('status', 'Signed out.');
    }

    /** Search box for the African institution a person studied or worked at. */
    public function institutions(Request $request, AfricanInstitutions $institutions): JsonResponse
    {
        return response()->json(collect($institutions->search((string) $request->query('q')))
            ->map(fn ($i) => $i + ['country_name' => Countries::name($i['country'])])->all());
    }

    private function finish(Request $request): RedirectResponse
    {
        $request->session()->forget(['join.linkedin', 'join.records']);

        return redirect()->route('contribute.thanks')->with('submitted', 'add');
    }

    /**
     * Who is signed in: with LinkedIn, ORCID, or both.
     *
     * @return array{via: string, name: string, orcid: ?string, sub: ?string, email_domain: ?string, picture: ?string}|null
     */
    private function identity(Request $request): ?array
    {
        $linkedIn = $request->session()->get('join.linkedin');
        $orcid = $request->session()->get('connect.orcid');
        if (! $linkedIn && ! $orcid) {
            return null;
        }

        return [
            'via' => $linkedIn ? 'linkedin' : 'orcid',
            'name' => $linkedIn['name'] ?? $request->session()->get('connect.name') ?? '',
            'orcid' => $orcid,
            'sub' => $linkedIn['sub'] ?? null,
            'email_domain' => $linkedIn['email_domain'] ?? null,
            'picture' => $linkedIn['picture'] ?? null,
        ];
    }

    /**
     * Found records, looked up once per sign-in and kept in the session.
     *
     * @return list<array<string, mixed>>
     */
    private function records(Request $request, array $identity, TieFinder $finder): array
    {
        $for = sha1($identity['orcid'].'|'.$identity['sub'].'|'.$identity['name']);
        $cached = $request->session()->get('join.records');
        if (($cached['for'] ?? null) === $for) {
            return $cached['list'];
        }

        $list = $identity['orcid']
            ? [$finder->fromOrcid($identity['orcid'], $identity['name'])]
            : ($identity['name'] !== '' ? $finder->byName($identity['name']) : []);

        $request->session()->put('join.records', ['for' => $for, 'list' => $list]);

        return $list;
    }
}
