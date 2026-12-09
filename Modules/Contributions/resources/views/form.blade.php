@php
    use Modules\Scholars\Enums\TieBasis;
    use Modules\Scholars\Support\Countries;

    $kind = old('kind', $kind);
    // Set when the visitor signed in with ORCID through the Connect module.
    $signedIn = session()->has('connect.orcid');
    $orcidSignIn = class_exists(\Modules\Connect\Services\OrcidSignIn::class) && app(\Modules\Connect\Services\OrcidSignIn::class)->configured();
    $err = fn ($f) => $errors->has($f) ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '';
@endphp

<x-catalog::layouts.app title="Add or update a scholar" description="Suggest a researcher for the DiAfriScholars directory, or correct a profile.">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Contribute',
        'title' => $scholar ? 'Update or remove a profile' : 'Add a scholar',
        'lede' => 'Suggest a researcher, including yourself, or correct a profile. Every submission is checked and reviewed before anything appears on the site.',
    ])

    <div class="container-page grid gap-12 py-12 lg:grid-cols-12">
        <form method="post" action="{{ route('contribute.store') }}" enctype="multipart/form-data" class="space-y-10 lg:col-span-8" data-contribution-form novalidate>
            @csrf
            <input type="hidden" name="started" value="{{ old('started', now()->timestamp) }}">
            <div class="hidden" aria-hidden="true">
                <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            </div>

            @if ($errors->any())
                <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <p class="font-semibold">Please check the highlighted fields.</p>
                </div>
            @endif

            {{-- 1. What --}}
            <fieldset>
                <legend class="font-serif text-xl font-semibold text-ink">1. What would you like to do?</legend>
                @if ($scholar)
                    <input type="hidden" name="scholar" value="{{ $scholar->slug }}">
                    <p class="mt-2 text-sm text-muted">About the profile of <a href="{{ route('scholars.show', $scholar) }}" class="link">{{ $scholar->name }}</a>.</p>
                @endif
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    @foreach (array_filter(['add' => $scholar ? null : 'Add a new scholar', 'update' => $scholar ? 'Correct this profile' : null, 'remove' => $scholar ? 'Remove this profile' : null]) as $value => $label)
                        <label class="card flex cursor-pointer items-center gap-3 px-4 py-3 text-sm font-medium text-ink has-[:checked]:border-forest-500 has-[:checked]:bg-forest-50">
                            <input type="radio" name="kind" value="{{ $value }}" class="accent-forest-700" @checked($kind === $value) data-kind> {{ $label }}
                        </label>
                    @endforeach
                </div>
            </fieldset>

            {{-- 2. Who --}}
            <fieldset>
                <legend class="font-serif text-xl font-semibold text-ink">2. Who is it?</legend>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div class="relative sm:col-span-2">
                        <label for="name" class="field-label">Full name</label>
                        <input id="name" name="name" type="text" autocomplete="off" required value="{{ old('name', $scholar?->name ?? ($signedIn ? session('connect.name') : null)) }}" class="input {{ $err('name') }}" data-lookup="{{ route('contribute.lookup') }}" aria-describedby="name-help">
                        <p id="name-help" class="mt-1 text-xs text-muted">As it appears on their university or employer page.</p>
                        @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        <div class="absolute inset-x-0 top-full z-20 mt-1 hidden" data-lookup-results></div>
                    </div>
                    <fieldset class="sm:col-span-2">
                        <legend class="field-label">Are you this person?</legend>
                        <div class="flex flex-wrap gap-5 text-sm text-body">
                            <label class="flex items-center gap-2"><input type="radio" name="is_self" value="1" class="accent-forest-700" @checked(old('is_self', $signedIn || request('self') ? '1' : null) === '1')> Yes, this is me</label>
                            <label class="flex items-center gap-2"><input type="radio" name="is_self" value="0" class="accent-forest-700" @checked(old('is_self', $signedIn || request('self') ? '1' : '0') === '0')> No, I am suggesting someone else</label>
                        </div>
                        @error('is_self')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        @unless ($scholar || $signedIn)
                            <p class="mt-2 text-xs text-muted">Adding yourself? <a href="{{ route('join.start') }}" class="link">Join with LinkedIn or ORCID</a> instead: we look up your ties for you.</p>
                        @endunless
                    </fieldset>
                    <div>
                        <label for="orcid" class="field-label">ORCID iD <span class="font-normal normal-case">(optional)</span></label>
                        <input id="orcid" name="orcid" type="text" placeholder="0000-0002-1825-0097" value="{{ old('orcid', $scholar?->orcid ?? ($signedIn ? session('connect.orcid') : null)) }}" class="input {{ $err('orcid') }}">
                        @error('orcid')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        @if ($signedIn)
                            <p class="mt-1 text-xs text-forest-700">✓ Signed in with ORCID as {{ session('connect.orcid') }}. The reviewer will see this.</p>
                        @elseif ($orcidSignIn)
                            <p class="mt-1 text-xs text-muted">Is this you? <a href="{{ route('connect.sign-in', ['next' => 'form']) }}" class="link">Sign in with ORCID</a> to fill this in and show the reviewer it is really you.</p>
                        @endif
                    </div>
                    <input type="hidden" name="openalex" value="{{ old('openalex', $scholar?->openalex) }}">
                    <div class="sm:col-span-2 rounded-md border border-line p-4">
                        <p class="field-label">Profile photo <span class="font-normal normal-case">(optional)</span></p>
                        <p class="text-xs text-muted">Profiles without a photo show a neutral avatar. Upload a photo, or give the address of one they already use publicly.</p>
                        <div class="mt-3 grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="photo_file" class="text-sm text-body">Upload a photo</label>
                                <input id="photo_file" name="photo_file" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm text-body file:mr-3 file:rounded-md file:border-0 file:bg-forest-50 file:px-3 file:py-2 file:text-forest-800 {{ $err('photo_file') }}">
                                @error('photo_file')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                                <p class="mt-1 text-xs text-muted">JPG, PNG or WebP, up to 5 MB. We remove hidden data such as location before storing it.</p>
                            </div>
                            <div>
                                <label for="photo_url" class="text-sm text-body">Or a link to a photo</label>
                                <input id="photo_url" name="photo_url" type="url" inputmode="url" placeholder="https://…/photo.jpg" value="{{ old('photo_url') }}" class="input mt-1 {{ $err('photo_url') }}">
                                @error('photo_url')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                                <p class="mt-1 text-xs text-muted">E.g. from their staff page: right-click the photo, then “Copy image address”.</p>
                            </div>
                        </div>
                        <label class="mt-3 flex items-start gap-2 text-sm text-body">
                            <input type="checkbox" name="photo_consent" value="1" class="mt-0.5 accent-forest-700" @checked(old('photo_consent'))>
                            <span>This is a photo of the person, and I have the right to share it (for example, it is my own photo, or they agreed).</span>
                        </label>
                        @error('photo_consent')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="fields" class="field-label">Research fields <span class="font-normal normal-case">(optional)</span></label>
                        <input id="fields" name="fields" type="text" placeholder="e.g. Development economics, Political science, Epidemiology" value="{{ old('fields') }}" class="input">
                    </div>
                </div>
            </fieldset>

            {{-- 3. Current role --}}
            <fieldset data-for-kind="add">
                <legend class="font-serif text-xl font-semibold text-ink">3. Their current role</legend>
                <p class="mt-1 text-sm text-muted">Where they do research today, outside Africa.</p>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="organization" class="field-label">Institution or employer</label>
                        <input id="organization" name="organization" type="text" value="{{ old('organization') }}" class="input {{ $err('organization') }}">
                        @error('organization')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="role" class="field-label">Position <span class="font-normal normal-case">(optional)</span></label>
                        <input id="role" name="role" type="text" placeholder="e.g. Assistant Professor" value="{{ old('role') }}" class="input">
                    </div>
                    <div>
                        <label for="country" class="field-label">Country</label>
                        <select id="country" name="country" class="input {{ $err('country') }}">
                            <option value="">Choose a country</option>
                            @foreach (Countries::all() as $code => $label)
                                @unless (Countries::isAfrican($code))
                                    <option value="{{ $code }}" @selected(old('country') === $code)>{{ $label }}</option>
                                @endunless
                            @endforeach
                        </select>
                        @error('country')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="role_url" class="field-label">Link that shows this role</label>
                        <input id="role_url" name="role_url" type="url" inputmode="url" placeholder="https://" value="{{ old('role_url') }}" class="input {{ $err('role_url') }}">
                        @error('role_url')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-muted">A university staff page, lab page or company team page.</p>
                    </div>
                </div>
            </fieldset>

            {{-- 4. African tie --}}
            <fieldset data-for-kind="add">
                <legend class="font-serif text-xl font-semibold text-ink">4. Their tie to Africa</legend>
                <p class="mt-1 text-sm text-muted">For example, a degree from a university in Africa, or a bio that says where they grew up.</p>
                <div class="mt-4 grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="tie_country" class="field-label">African country</label>
                        <select id="tie_country" name="tie_country" class="input {{ $err('tie_country') }}">
                            <option value="">Choose a country</option>
                            @foreach (Countries::african() as $code => $label)
                                <option value="{{ $code }}" @selected(old('tie_country') === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                        @error('tie_country')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="tie_basis" class="field-label">What does the link show?</label>
                        <select id="tie_basis" name="tie_basis" class="input {{ $err('tie_basis') }}">
                            <option value="">Choose one</option>
                            @foreach ([TieBasis::Education, TieBasis::BirthOrUpbringing, TieBasis::Roster, TieBasis::SelfDeclared] as $b)
                                <option value="{{ $b->value }}" @selected(old('tie_basis') === $b->value)>{{ $b->label() }}</option>
                            @endforeach
                        </select>
                        @error('tie_basis')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label for="tie_url" class="field-label">Link that shows this tie</label>
                        <input id="tie_url" name="tie_url" type="url" inputmode="url" placeholder="https://" value="{{ old('tie_url') }}" class="input {{ $err('tie_url') }}">
                        @error('tie_url')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        <p class="mt-1 text-xs text-muted">A CV, official bio, ORCID record or interview. It can be the same page as above.</p>
                    </div>
                </div>
            </fieldset>

            {{-- 5. Notes --}}
            <fieldset>
                <legend class="font-serif text-xl font-semibold text-ink"><span data-for-kind="add">5. Anything else?</span><span data-for-kind="update remove" class="hidden">3. What should change?</span></legend>
                <label for="notes" class="sr-only">Notes</label>
                <textarea id="notes" name="notes" rows="4" class="input mt-4 {{ $err('notes') }}" placeholder="Corrections, a newer role, or why the profile should be removed.">{{ old('notes') }}</textarea>
                @error('notes')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
            </fieldset>

            <div class="flex flex-wrap items-center gap-4 border-t border-line pt-6">
                <button type="submit" class="btn-primary px-6">Submit for review</button>
                <p class="text-sm text-muted">Nothing is published until it has been checked and approved.</p>
            </div>
        </form>

        <aside class="lg:col-span-4">
            <div class="card space-y-4 p-6 text-sm leading-relaxed lg:sticky lg:top-24">
                <h2 class="font-sans text-sm font-semibold text-ink">What happens next</h2>
                <ol class="list-decimal space-y-2 pl-5 text-body">
                    <li>We check that the person’s name appears on the links you gave.</li>
                    <li>A maintainer reviews the details.</li>
                    <li>If everything is confirmed, the profile goes live, with your links listed as its sources.</li>
                </ol>
                <h2 class="pt-2 font-sans text-sm font-semibold text-ink">Privacy</h2>
                <p class="text-body">Submissions stay private and are never posted publicly. We only list public professional information. <a href="{{ route('privacy') }}" class="link">Privacy notice</a></p>
            </div>
        </aside>
    </div>
</x-catalog::layouts.app>
