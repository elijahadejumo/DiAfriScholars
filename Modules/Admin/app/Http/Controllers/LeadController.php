<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Admin\Http\Requests\RecordRequest;
use Modules\Admin\Support\ProposedRecord;
use Modules\Pipeline\Jobs\CheckLeadPages;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Services\LeadEnricher;
use Modules\Pipeline\Services\PhotoUpload;
use Modules\Pipeline\Services\Publisher;
use Modules\Scholars\Support\Countries;
use Modules\Scholars\Support\Disciplines;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->input('status', 'open');
        $leads = Lead::query()
            ->when($status === 'open', fn ($q) => $q->open(), fn ($q) => $q->where('status', $status))
            ->when($request->input('source'), fn ($q, $s) => $q->where('source', $s))
            ->when($request->input('kind'), fn ($q, $k) => $q->where('kind', $k))
            ->when($request->input('tie'), fn ($q, $c) => $q->where('african_ties', 'like', '%"country":"'.strtoupper($c).'"%'))
            ->when($request->input('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('current', 'like', "%{$term}%")))
            ->when($request->input('discipline'), function ($q, $d) {
                $slugs = $d === 'social' ? array_keys(Disciplines::byArea()['social']) : (Disciplines::isValid($d) ? [$d] : []);
                $q->where(fn ($w) => collect($slugs)->each(fn ($s) => $w->orWhereJsonContains('disciplines', $s)));
            })
            ->when($request->boolean('photo'), fn ($q) => $q->whereNotNull('photo_url'))
            ->when($request->boolean('studied'), fn ($q) => $q->whereNotNull('education')->where(function ($w) {
                foreach (Countries::AFRICA as $c) {
                    $w->orWhere('education', 'like', '%"country":"'.$c.'"%');
                }
            }))
            ->orderByRaw("case when source = 'submission' then 0 else 1 end")
            ->orderByDesc('score')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin::leads.index', ['leads' => $leads, 'status' => $status]);
    }

    public function show(Lead $lead): View
    {
        $record = ProposedRecord::fromLead($lead);

        return view('admin::leads.show', [
            'lead' => $lead,
            'record' => $record,
            'staffSearch' => ProposedRecord::staffSearch($record['name'], $record['organization'] ?: null, $record['organization_ror'] ?: null),
            'next' => Lead::open()->whereKeyNot($lead->id)->orderByDesc('score')->first(),
        ]);
    }

    public function approve(RecordRequest $request, Lead $lead, Publisher $publisher): RedirectResponse
    {
        $scholar = $publisher->publish($request->validated(), $request->user()->name, $lead->kind === 'update' ? $lead->scholar : null, $lead);

        return $this->next($lead, "Published {$scholar->name}.", route('scholars.show', $scholar));
    }

    /** The private, not-yet-approved photo uploaded with a submission (admins only). */
    public function upload(Lead $lead): StreamedResponse
    {
        abort_unless($lead->photo_upload && Storage::disk('local')->exists($lead->photo_upload), 404);

        return Storage::disk('local')->response($lead->photo_upload, null, ['Cache-Control' => 'private, no-store']);
    }

    public function reject(Request $request, Lead $lead, PhotoUpload $photos): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $photos->deletePending($lead->photo_upload);
        $lead->update(['photo_upload' => null]);
        $lead->update(['status' => 'rejected', 'review_note' => $data['reason'], 'reviewed_by' => $request->user()->name, 'reviewed_at' => now()]);

        return $this->next($lead, "Rejected {$lead->name}.");
    }

    public function defer(Request $request, Lead $lead): RedirectResponse
    {
        $lead->update(['status' => 'deferred', 'review_note' => $request->input('reason'), 'reviewed_by' => $request->user()->name, 'reviewed_at' => now(), 'score' => max(0, $lead->score - 20)]);

        return $this->next($lead, "Deferred {$lead->name}.");
    }

    public function recheck(Lead $lead, LeadEnricher $enricher): RedirectResponse
    {
        $enricher->enrich($lead);
        if ($lead->role_url || $lead->tie_url) {
            CheckLeadPages::dispatchSync($lead->id);
        }

        return back()->with('status', 'Sources checked again.');
    }

    /** A removal request: delete the profile and suppress the person for good. */
    public function remove(Request $request, Lead $lead, Publisher $publisher): RedirectResponse
    {
        abort_unless($lead->kind === 'remove' && $lead->scholar, 404);
        $name = $lead->scholar->name;
        $publisher->remove($lead->scholar, $request->user()->name, 'Removal request: '.($lead->notes ?: 'no reason given'), $lead);

        return $this->next($lead, "Removed {$name} and added them to the suppression list.");
    }

    private function next(Lead $lead, string $message, ?string $link = null): RedirectResponse
    {
        $next = Lead::open()->whereKeyNot($lead->id)->orderByRaw("case when source = 'submission' then 0 else 1 end")->orderByDesc('score')->first();

        return ($next ? redirect()->route('admin.leads.show', $next) : redirect()->route('admin.leads.index'))
            ->with('status', $message)->with('status_link', $link);
    }
}
