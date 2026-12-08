<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Admin\Http\Requests\RecordRequest;
use Modules\Admin\Support\ProposedRecord;
use Modules\Pipeline\Models\Suppression;
use Modules\Pipeline\Services\PhotoUpload;
use Modules\Pipeline\Services\Publisher;
use Modules\Scholars\Models\Scholar;
use RuntimeException;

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

    /** Add a researcher directly, with the same evidence rules as the review queue. */
    public function create(): View
    {
        return view('admin::scholars.create', ['record' => ProposedRecord::blank()]);
    }

    public function store(RecordRequest $request, Publisher $publisher, PhotoUpload $photos): RedirectResponse
    {
        $data = $request->validated();
        $this->ensureNew($data);
        $pending = $this->storePhoto($request->file('photo_file'), $photos);

        $scholar = $publisher->publish($data, $request->user()->name);
        $this->attachPhoto($scholar, $pending, $photos);

        return redirect()->route('admin.scholars.edit', $scholar)
            ->with('status', "Published {$scholar->name}.")
            ->with('status_link', route('scholars.show', $scholar));
    }

    public function edit(Scholar $scholar): View
    {
        return view('admin::scholars.edit', [
            'scholar' => $scholar,
            'record' => ProposedRecord::fromScholar($scholar),
            'staffSearch' => ProposedRecord::staffSearch($scholar->name, $scholar->organization, $scholar->organization_ror),
        ]);
    }

    public function update(RecordRequest $request, Scholar $scholar, Publisher $publisher, PhotoUpload $photos): RedirectResponse
    {
        $pending = $this->storePhoto($request->file('photo_file'), $photos);
        $publisher->publish($request->validated(), $request->user()->name, $scholar);
        $this->attachPhoto($scholar, $pending, $photos);

        return redirect()->route('admin.scholars.edit', $scholar)->with('status', "Saved {$scholar->name} and marked it verified today.");
    }

    public function destroy(Request $request, Scholar $scholar, Publisher $publisher): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $publisher->remove($scholar, $request->user()->name, $data['reason']);

        return redirect()->route('admin.scholars.index')->with('status', "Removed {$scholar->name} and added them to the suppression list.");
    }

    /**
     * Refuse people who asked to be removed, and people already in the directory.
     *
     * @param  array<string, mixed>  $data
     */
    private function ensureNew(array $data): void
    {
        $orcid = ($data['orcid'] ?? null) ?: null;
        $openalex = ($data['openalex'] ?? null) ?: null;

        if (Suppression::blocks($orcid, $openalex, $data['name'], $data['organization'])) {
            throw ValidationException::withMessages(['name' => 'This person is on the suppression list: they asked to be removed. They cannot be added again.']);
        }

        $existing = Scholar::query()
            ->where(fn ($q) => $q
                ->when($orcid, fn ($w) => $w->orWhere('orcid', $orcid))
                ->when($openalex, fn ($w) => $w->orWhere('openalex', $openalex))
                ->orWhere(fn ($w) => $w->whereRaw('lower(name) = ?', [Str::lower(trim($data['name']))])
                    ->whereRaw('lower(organization) = ?', [Str::lower(trim($data['organization']))])))
            ->first();

        if ($existing) {
            throw ValidationException::withMessages(['name' => "{$existing->name} is already in the directory. Edit their profile instead."]);
        }
    }

    /** Clean and hold the photo privately until the record is saved. */
    private function storePhoto(?UploadedFile $file, PhotoUpload $photos): ?string
    {
        if (! $file) {
            return null;
        }

        try {
            return $photos->storePending($file);
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['photo_file' => 'That image could not be read. Try a different JPEG, PNG or WebP file.']);
        }
    }

    private function attachPhoto(Scholar $scholar, ?string $pending, PhotoUpload $photos): void
    {
        if (! $pending) {
            return;
        }

        $photos->deletePublic($scholar->photo_path);
        $scholar->update(['photo_path' => $photos->publish($pending)]);
    }
}
