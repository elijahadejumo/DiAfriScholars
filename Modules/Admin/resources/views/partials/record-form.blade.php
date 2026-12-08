{{-- Editable scholar record. Expects $record (array). Field names match RecordRequest. --}}
@php
    use Modules\Scholars\Enums\TieBasis;
    use Modules\Scholars\Enums\Track;
    use Modules\Scholars\Support\Countries;

    $v = fn ($key, $default = null) => old($key, data_get($record, $key, $default));
    $evidence = old('evidence', $record['evidence']);
    $evidence = array_pad(array_values($evidence), max(count($evidence) + 1, 3), ['url' => '', 'supports' => 'current role', 'quote' => '', 'retrieved' => now()->toDateString()]);
    $education = old('education', $record['education']);
    $education = array_pad(array_values($education), count($education) + 1, ['degree' => '', 'institution' => '', 'country' => '', 'year' => '']);
    $tieCountries = (array) $v('tie_countries', []);
@endphp

<div class="space-y-6">
    <section class="card p-5">
        <h2 class="font-sans text-sm font-semibold">Person</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-3"><label class="field-label" for="r-name">Display name</label><input id="r-name" name="name" value="{{ $v('name') }}" class="input" required></div>
            <div><label class="field-label" for="r-orcid">ORCID iD</label><input id="r-orcid" name="orcid" value="{{ $v('orcid') }}" class="input"></div>
            <div><label class="field-label" for="r-openalex">OpenAlex ID</label><input id="r-openalex" name="openalex" value="{{ $v('openalex') }}" class="input"></div>
            <div><label class="field-label" for="r-home">Homepage</label><input id="r-home" name="homepage" value="{{ $v('homepage') }}" class="input" placeholder="https://"></div>
        </div>
    </section>

    <section class="card p-5" data-photo-picker data-endpoint="{{ route('admin.photos.candidates') }}">
        <div class="flex flex-wrap items-baseline justify-between gap-3">
            <h2 class="font-sans text-sm font-semibold">Photo <span class="font-normal text-muted">{{ empty($photoFile) ? '(linked from its original site, never stored)' : '(link to it on its original site, or upload a file)' }}</span></h2>
            <div class="flex gap-2">
                @if (! empty($staffSearch))
                    <a href="{{ $staffSearch }}" target="_blank" rel="noopener" class="btn-secondary py-1.5 text-xs" title="Opens a web search limited to their institution’s website. Paste the page address into Homepage to scan it for a photo.">Find staff page ↗</a>
                @endif
                <button type="button" class="btn-secondary py-1.5 text-xs" data-photo-find>Find photos</button>
            </div>
        </div>
        <div class="mt-4 flex flex-col gap-4 sm:flex-row sm:items-start">
            <span class="relative inline-block size-24 shrink-0 overflow-hidden rounded-full bg-forest-50 ring-1 ring-forest-100">
                <span class="absolute inset-0 flex items-center justify-center text-xs text-muted" data-photo-empty>No photo</span>
                <img src="{{ $v('photo_url') }}" alt="" referrerpolicy="no-referrer" class="absolute inset-0 size-full object-cover object-top {{ $v('photo_url') ? '' : 'hidden' }}" data-photo-preview>
            </span>
            <div class="grid flex-1 gap-3">
                <div><label class="field-label" for="r-photo">Image URL (https)</label><input id="r-photo" name="photo_url" value="{{ $v('photo_url') }}" class="input" placeholder="https://…/photo.jpg" data-photo-url></div>
                <div><label class="field-label" for="r-photo-src">Found on page</label><input id="r-photo-src" name="photo_source" value="{{ $v('photo_source') }}" class="input" placeholder="https://… (credited on the profile)" data-photo-source></div>
            </div>
        </div>
        @if (! empty($uploadUrl))
            <div class="mt-4 flex items-center gap-4 rounded-md border border-forest-200 bg-forest-50 p-3">
                <img src="{{ $uploadUrl }}" alt="Uploaded photo" class="size-20 rounded-full object-cover object-top ring-1 ring-forest-100">
                <label class="flex items-start gap-2 text-sm text-ink">
                    <input type="checkbox" name="use_upload" value="1" class="mt-0.5 accent-forest-700" @checked(old('use_upload', true))>
                    <span><strong>Use the uploaded photo.</strong> <span class="text-muted">It was sent with this submission. Approving moves it to public storage; unticking deletes it.</span></span>
                </label>
            </div>
        @elseif (! empty($scholarPhotoPath))
            <div class="mt-4 flex items-center gap-4 rounded-md border border-line p-3">
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($scholarPhotoPath) }}" alt="Stored photo" class="size-20 rounded-full object-cover object-top ring-1 ring-line">
                <label class="flex items-start gap-2 text-sm text-ink">
                    <input type="checkbox" name="remove_upload" value="1" class="mt-0.5 accent-forest-700">
                    <span><strong>Remove the stored photo.</strong> <span class="text-muted">This uploaded photo is shown instead of any linked one.</span></span>
                </label>
            </div>
        @endif
        @if (! empty($photoFile))
            <div class="mt-4 rounded-md border border-dashed border-line p-3">
                <label for="r-photo-file" class="field-label">Or upload a photo file</label>
                <input id="r-photo-file" type="file" name="photo_file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-body file:mr-3 file:rounded-md file:border-0 file:bg-forest-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-forest-800 hover:file:bg-forest-100">
                <p class="mt-1.5 text-xs text-muted">JPEG, PNG or WebP, up to 5 MB. It is resized and stripped of hidden data (such as location) before it is stored, and is shown instead of a linked photo.</p>
            </div>
        @endif
        <p class="mt-3 hidden text-xs text-muted" data-photo-status></p>
        <div class="mt-3 grid grid-cols-4 gap-3 sm:grid-cols-6" data-photo-results></div>
        <p class="mt-3 text-xs text-muted">Optional. Only use a photo that clearly shows this person, from Wikimedia Commons or a page they or their employer publish. Leave empty to show an avatar.</p>
    </section>

    <section class="card p-5">
        <h2 class="font-sans text-sm font-semibold">Current role <span class="font-normal text-muted">(outside Africa)</span></h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="field-label" for="r-track">Career stage</label>
                <select id="r-track" name="track" class="input">
                    @foreach (Track::cases() as $t)<option value="{{ $t->value }}" @selected($v('track') === $t->value)>{{ $t->singular() }}</option>@endforeach
                </select>
            </div>
            <div><label class="field-label" for="r-rank">Position, as printed</label><input id="r-rank" name="rank" value="{{ $v('rank') }}" class="input" placeholder="e.g. Associate Professor"></div>
            <div><label class="field-label" for="r-org">Institution or employer</label><input id="r-org" name="organization" value="{{ $v('organization') }}" class="input"></div>
            <div><label class="field-label" for="r-unit">Department or unit</label><input id="r-unit" name="unit" value="{{ $v('unit') }}" class="input"></div>
            <div>
                <label class="field-label" for="r-country">Country</label>
                <select id="r-country" name="country" class="input">
                    <option value="">Choose</option>
                    @foreach (Countries::all() as $c => $n)<option value="{{ $c }}" @selected($v('country') === $c)>{{ $n }}</option>@endforeach
                </select>
            </div>
            <div><label class="field-label" for="r-ror">ROR ID</label><input id="r-ror" name="organization_ror" value="{{ $v('organization_ror') }}" class="input" placeholder="https://ror.org/…"></div>
        </div>
    </section>

    <section class="card p-5">
        <h2 class="font-sans text-sm font-semibold">African tie</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <label class="field-label" for="r-tie">Countries <span class="font-normal normal-case">(hold ⌘/Ctrl for several)</span></label>
                <select id="r-tie" name="tie_countries[]" multiple size="6" class="input">
                    @foreach (Countries::african() as $c => $n)<option value="{{ $c }}" @selected(in_array($c, $tieCountries, true))>{{ $n }}</option>@endforeach
                </select>
            </div>
            <fieldset>
                <legend class="field-label">Basis</legend>
                <div class="space-y-1.5 text-sm text-body">
                    @foreach (TieBasis::cases() as $b)
                        <label class="flex items-start gap-2"><input type="checkbox" name="tie_basis[]" value="{{ $b->value }}" class="mt-0.5 accent-forest-700" @checked(in_array($b->value, (array) $v('tie_basis', []), true))> <span>{{ $b->label() }}@unless ($b->sufficientAlone())<span class="text-xs text-muted"> (weak on its own)</span>@endunless</span></label>
                    @endforeach
                </div>
            </fieldset>
        </div>
    </section>

    <section class="card p-5">
        <div class="flex items-baseline justify-between gap-4">
            <h2 class="font-sans text-sm font-semibold">Sources <span class="font-normal text-muted">(shown on the profile)</span></h2>
            <p class="text-xs text-muted">Need one for the current role and one for the African tie. Leave a row blank to drop it.</p>
        </div>
        <div class="mt-4 space-y-4">
            @foreach ($evidence as $i => $e)
                <div class="grid gap-3 rounded-md border border-line p-3 sm:grid-cols-12">
                    <div class="sm:col-span-7"><label class="field-label" for="ev-{{ $i }}-url">URL</label><input id="ev-{{ $i }}-url" name="evidence[{{ $i }}][url]" value="{{ $e['url'] ?? '' }}" class="input" placeholder="https://"></div>
                    <div class="sm:col-span-3">
                        <label class="field-label" for="ev-{{ $i }}-sup">Supports</label>
                        <select id="ev-{{ $i }}-sup" name="evidence[{{ $i }}][supports]" class="input">
                            @foreach (['current role', 'african tie', 'education'] as $s)<option value="{{ $s }}" @selected(($e['supports'] ?? '') === $s)>{{ ucfirst($s) }}</option>@endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2"><label class="field-label" for="ev-{{ $i }}-ret">Retrieved</label><input id="ev-{{ $i }}-ret" type="date" name="evidence[{{ $i }}][retrieved]" value="{{ $e['retrieved'] ?? now()->toDateString() }}" class="input"></div>
                    <div class="sm:col-span-12"><label class="field-label" for="ev-{{ $i }}-q">Exact text on the page</label><input id="ev-{{ $i }}-q" name="evidence[{{ $i }}][quote]" value="{{ $e['quote'] ?? '' }}" class="input" placeholder="e.g. B.Sc. Computer Science, University of Lagos"></div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="card p-5">
        <h2 class="font-sans text-sm font-semibold">Fields and education</h2>
        <div class="mt-4">
            <label class="field-label" for="r-fields">Fields <span class="font-normal normal-case">(comma-separated, up to 5)</span></label>
            <input id="r-fields" name="fields_text" value="{{ old('fields_text', implode(', ', $record['fields'] ?? [])) }}" class="input">
        </div>
        <div class="mt-5 space-y-3">
            <p class="field-label">Education</p>
            @foreach ($education as $i => $ed)
                <div class="grid gap-2 sm:grid-cols-12">
                    <input name="education[{{ $i }}][degree]" value="{{ $ed['degree'] ?? '' }}" class="input sm:col-span-2" placeholder="Degree" aria-label="Degree">
                    <input name="education[{{ $i }}][institution]" value="{{ $ed['institution'] ?? '' }}" class="input sm:col-span-6" placeholder="Institution" aria-label="Institution">
                    <select name="education[{{ $i }}][country]" class="input sm:col-span-2" aria-label="Country">
                        <option value="">Country</option>
                        @foreach (Countries::all() as $c => $n)<option value="{{ $c }}" @selected(strtoupper($ed['country'] ?? '') === $c)>{{ $n }}</option>@endforeach
                    </select>
                    <input name="education[{{ $i }}][year]" value="{{ $ed['year'] ?? '' }}" class="input sm:col-span-2" placeholder="Year" aria-label="Year" inputmode="numeric">
                </div>
            @endforeach
        </div>
    </section>
</div>
