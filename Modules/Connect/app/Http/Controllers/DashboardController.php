<?php

namespace Modules\Connect\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Modules\Connect\Models\ConnectProfile;
use Modules\Pipeline\Models\Lead;
use Modules\Scholars\Enums\OpenTo;
use Modules\Scholars\Models\Scholar;

/**
 * The researcher's own Connect settings. Everything here takes effect at once:
 * ORCID has proved who they are, and only they can set these.
 */
class DashboardController extends Controller
{
    public function show(Request $request): View
    {
        $orcid = $request->session()->get('connect.orcid');
        $scholar = $this->scholar($request);

        return view('connect::dashboard', [
            'orcid' => $orcid,
            'name' => $request->session()->get('connect.name'),
            'scholar' => $scholar,
            'profile' => $scholar ? ConnectProfile::where('scholar_id', $scholar->id)->first() : null,
            'pending' => ! $scholar && Lead::open()->where('orcid', $orcid)->exists(),
        ]);
    }

    /** Save the settings. Saving also starts a fresh 12-month period. */
    public function update(Request $request): RedirectResponse
    {
        $scholar = $this->scholar($request) ?? abort(403);
        $data = $request->validate([
            'open_to' => ['nullable', 'array'],
            'open_to.*' => [Rule::enum(OpenTo::class)],
            'note' => ['nullable', 'string', 'max:280'],
            'contact_url' => ['nullable', 'url:https', 'max:2048'],
        ], [
            'contact_url.url' => 'Use a full https:// link, such as your staff page or booking page.',
        ]);

        $profile = ConnectProfile::firstOrNew(['scholar_id' => $scholar->id]);
        $profile->fill([
            'orcid' => $scholar->orcid,
            'open_to' => array_values(array_unique($data['open_to'] ?? [])),
            'note' => trim((string) ($data['note'] ?? '')) ?: null,
            'contact_url' => ($data['contact_url'] ?? null) ?: null,
            'paused' => false,
        ])->renew()->save();

        return back()->with('status', $profile->signals()
            ? 'Saved. Your profile shows this now, until '.$profile->expires_at->format('j F Y').'.'
            : 'Saved. Nothing is switched on, so your profile shows no Connect section.');
    }

    /** Switch everything off (or back on) without losing the settings. */
    public function pause(Request $request): RedirectResponse
    {
        $profile = $this->profile($request);
        $pausing = ! $profile->paused;
        $profile->paused = $pausing;
        if (! $pausing && $profile->isExpired()) {
            $profile->renew();
        }
        $profile->save();

        return back()->with('status', $pausing ? 'Switched off. Nothing shows on your profile until you switch it back on.' : 'Switched back on.');
    }

    public function renew(Request $request): RedirectResponse
    {
        $profile = $this->profile($request)->renew();
        $profile->save();

        return back()->with('status', 'Renewed until '.$profile->expires_at->format('j F Y').'.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->profile($request)->delete();

        return back()->with('status', 'Your Connect entry is deleted. Your directory profile itself is unchanged.');
    }

    private function scholar(Request $request): ?Scholar
    {
        return Scholar::published()->where('orcid', $request->session()->get('connect.orcid'))->first();
    }

    private function profile(Request $request): ConnectProfile
    {
        $scholar = $this->scholar($request) ?? abort(403);

        return ConnectProfile::where('scholar_id', $scholar->id)->firstOrFail();
    }
}
