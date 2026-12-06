<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Admin\Http\Requests\RecordRequest;
use Modules\Admin\Support\ProposedRecord;
use Modules\Pipeline\Services\Publisher;
use Modules\Scholars\Models\Scholar;

class ScholarController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin::scholars.index', [
            'scholars' => Scholar::query()
                ->when($request->input('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%{$t}%")->orWhere('organization', 'like', "%{$t}%")))
                ->orderByDesc('updated_at')
                ->paginate(30)->withQueryString(),
        ]);
    }

    public function edit(Scholar $scholar): View
    {
        return view('admin::scholars.edit', [
            'scholar' => $scholar,
            'record' => ProposedRecord::fromScholar($scholar),
            'staffSearch' => ProposedRecord::staffSearch($scholar->name, $scholar->organization, $scholar->organization_ror),
        ]);
    }

    public function update(RecordRequest $request, Scholar $scholar, Publisher $publisher): RedirectResponse
    {
        $publisher->publish($request->validated(), $request->user()->name, $scholar);

        return redirect()->route('admin.scholars.edit', $scholar)->with('status', 'Saved and re-verified today.');
    }

    public function destroy(Request $request, Scholar $scholar, Publisher $publisher): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $publisher->remove($scholar, $request->user()->name, $data['reason']);

        return redirect()->route('admin.scholars.index')->with('status', "Removed {$scholar->name} and added them to the suppression list.");
    }
}
