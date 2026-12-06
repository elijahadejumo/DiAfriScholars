<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Modules\Pipeline\Jobs\CheckLeadPages;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Pipeline\Services\LeadScorer;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;

class ImportController extends Controller
{
    public function index(): View
    {
        return view('admin::import');
    }

    /**
     * CSV columns (header row required): name, role_url, tie_url, tie_country, organization, country, orcid, notes.
     * Only name is required; each row becomes a private lead.
     */
    public function csv(Request $request, LeadScorer $scorer): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => Str::snake(trim((string) $h)), fgetcsv($handle) ?: []);
        if (! in_array('name', $header, true)) {
            return back()->withErrors(['file' => 'The first row must be a header that includes a "name" column.']);
        }

        $created = $skipped = 0;
        while (($row = fgetcsv($handle)) !== false && $created + $skipped < 2000) {
            $r = array_combine($header, array_pad(array_slice($row, 0, count($header)), count($header), null));
            $name = trim((string) ($r['name'] ?? ''));
            $orcid = preg_match('/\d{4}-\d{4}-\d{4}-\d{3}[\dX]/', (string) ($r['orcid'] ?? ''), $m) ? $m[0] : null;
            $url = fn ($k) => filter_var($r[$k] ?? null, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $r[$k]) ? $r[$k] : null;
            $tie = strtoupper(trim((string) ($r['tie_country'] ?? '')));
            $country = strtoupper(trim((string) ($r['country'] ?? '')));

            if ($name === '' || ($orcid && (Lead::where('orcid', $orcid)->exists() || Scholar::where('orcid', $orcid)->exists()))
                || Suppression::blocks($orcid, null, $name, $r['organization'] ?? null)) {
                $skipped++;

                continue;
            }

            $lead = Lead::create([
                'source' => 'csv',
                'source_ref' => (string) Str::uuid(),
                'name' => Str::limit($name, 160, ''),
                'orcid' => $orcid,
                'role_url' => $url('role_url'),
                'tie_url' => $url('tie_url'),
                'tie_country' => Countries::isAfrican($tie) ? $tie : null,
                'african_ties' => Countries::isAfrican($tie) ? [['institution' => null, 'country' => $tie, 'years' => [], 'source' => 'csv']] : null,
                'current' => array_filter(['organization' => $r['organization'] ?? null, 'country' => Countries::isValid($country) ? $country : null]) ?: null,
                'notes' => isset($r['notes']) ? Str::limit($r['notes'], 3000, '') : null,
            ]);
            $lead->update(['score' => $scorer->score($lead)]);
            if ($lead->role_url || $lead->tie_url) {
                CheckLeadPages::dispatchAfterResponse($lead->id);
            }
            $created++;
        }
        fclose($handle);

        return redirect()->route('admin.leads.index', ['source' => 'csv'])->with('status', "Imported {$created} leads, skipped {$skipped}.");
    }

    /** Run a discovery job after the response, so the page returns immediately. */
    public function run(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'job' => ['required', Rule::in(['openalex', 'orcid-alumni', 'enrich'])],
            'country' => ['nullable', Rule::in(Countries::AFRICA)],
            'limit' => ['required', 'integer', 'between:1,500'],
            'area' => ['nullable', Rule::in(['social', '20', '14', '33', '12', '32'])],
        ]);

        $args = ['--limit' => $data['limit']] + ($data['country'] && $data['job'] !== 'enrich' ? ['--country' => [$data['country']]] : []);
        if ($data['job'] === 'openalex' && ! empty($data['area'])) {
            // Fewer, longer works are normal outside the sciences, so the bar is lower.
            $args += ['--field' => $data['area'], '--min-works' => 3];
        }
        dispatch(fn () => Artisan::call('pipeline:'.$data['job'], $args))->afterResponse();

        return back()->with('status', 'Started. New leads will appear in the review queue in a few minutes.');
    }
}
