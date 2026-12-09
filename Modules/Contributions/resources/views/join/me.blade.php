@php
    use Modules\Scholars\Enums\TieBasis;
    use Modules\Scholars\Support\Countries;

    $err = fn ($f) => $errors->has($f) ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : '';
    $firstName = strtok($identity['name'], ' ') ?: 'there';
    $signedInWithOrcid = $identity['via'] === 'orcid';
    $chosen = old('record', $signedInWithOrcid || count($records) === 1 ? ($best['key'] ?? '') : null);
    $kindLabel = ['education' => 'Studied', 'work' => 'Worked', 'publications' => 'Published from'];
    $years = fn ($y) => $y ? ' · '.min($y).(max($y) != min($y) ? '–'.max($y) : '') : '';
@endphp

<x-catalog::layouts.app title="Join DiAfriScholars">
    <div class="container-page py-12">
        <div class="flex flex-wrap items-center gap-4">
            @if ($identity['picture'])
                <img src="{{ $identity['picture'] }}" alt="" referrerpolicy="no-referrer" class="size-16 rounded-full object-cover ring-1 ring-line">
            @endif
            <div>
                <p class="text-sm font-semibold tracking-wide text-forest-700 uppercase">Join</p>
                <h1 class="text-3xl font-semibold">Hello, {{ $firstName }}</h1>
                <div class="mt-1 text-sm text-muted">
                    Signed in with {{ $signedInWithOrcid ? 'ORCID '.$identity['orcid'] : 'LinkedIn' }}{{ $identity['email_domain'] ? ' · email at '.$identity['email_domain'] : '' }}.
                    <form method="post" action="{{ route('join.sign-out') }}" class="inline">@csrf<button class="link">Not you? Sign out</button></form>
                </div>
            </div>
        </div>

        @if ($listed)
            <div class="mt-6 rounded-md border border-ocean-100 bg-ocean-50 px-4 py-3 text-sm text-ink">
                <a href="{{ route('scholars.show', $listed) }}" class="link font-medium">{{ $listed->name }}</a> is already in the directory. If that is you,
                <a href="{{ route('contribute.form', ['scholar' => $listed->slug, 'kind' => 'update']) }}" class="link">suggest a correction</a> instead.
            </div>
        @endif

        <form method="post" action="{{ route('join.store') }}" enctype="multipart/form-data" class="mt-10 grid gap-12 lg:grid-cols-12" data-join-form novalidate>
            @csrf
            <div class="space-y-10 lg:col-span-8">
                @if ($errors->any())
                    <div class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <p class="font-semibold">Please check the highlighted fields.</p>
                    </div>
                @endif

                {{-- 1. African tie --}}
                <fieldset>
                    <legend class="font-serif text-xl font-semibold text-ink">1. Your tie to Africa</legend>
                    @if ($records)
                        <p class="mt-1 text-sm text-muted">{{ $signedInWithOrcid ? 'From your ORCID record' : 'We found these on ORCID and OpenAlex under your name. Choose the one that is you' }}. A maintainer checks it before anything is published.</p>
                        <div class="mt-4 space-y-3">
                            @foreach ($records as $r)
                                <label class="card flex cursor-pointer gap-3 p-4 text-sm has-[:checked]:border-forest-500 has-[:checked]:bg-forest-50">
                                    <input type="radio" name="record" value="{{ $r['key'] }}" class="mt-1 accent-forest-700" @checked($chosen === $r['key'])
                                        data-organization="{{ $r['current']['organization'] ?? '' }}" data-country="{{ $r['current']['country'] ?? '' }}" data-fields="{{ implode(', ', $r['fields'] ?? []) }}">
                                    <span class="min-w-0 flex-1">
                                        @if ($r['current'])
                                            <span class="block font-medium text-ink">Now: {{ $r['current']['organization'] }}{{ $r['current']['country'] ? ', '.Countries::name($r['current']['country']) : '' }}</span>
                                        @endif
                                        <span class="mt-1 block space-y-0.5 text-body">
                                            @forelse ($r['ties'] as $t)
                                                <span class="block">✓ {{ $kindLabel[$t['kind']] ?? 'Affiliated' }}{{ $t['role'] ? ' ('.$t['role'].')' : '' }}: <strong class="font-medium text-ink">{{ $t['institution'] }}</strong>, {{ Countries::name($t['country']) }}<span class="text-muted">{{ $years($t['years']) }}</span></span>
                                            @empty
                                                <span class="block text-muted">No African institution on this record yet. Add your tie below.</span>
                                            @endforelse
                                        </span>
                                        <span class="mt-1 block text-xs text-muted">
                                            {{ $r['orcid'] ? 'ORCID '.$r['orcid'] : '' }}{{ $r['orcid'] && $r['openalex'] ? ' · ' : '' }}{{ $r['openalex'] ? 'OpenAlex'.(isset($r['works']) ? ', '.$r['works'].' publications' : '') : '' }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                            @unless ($signedInWithOrcid)
                                <label class="card flex cursor-pointer items-center gap-3 p-4 text-sm has-[:checked]:border-forest-500 has-[:checked]:bg-forest-50">
                                    <input type="radio" name="record" value="" class="accent-forest-700" @checked($chosen === '')> None of these is me
                                </label>
                            @endunless
                        </div>
                        @error('record')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                    @else
                        <p class="mt-1 text-sm text-muted">We could not find you on ORCID or OpenAlex, which is common for students and early-career researchers. Tell us below.</p>
                    @endif

                    <details class="mt-4 rounded-md border border-line p-4" @if (! $records || old('tie_country') || $errors->has('tie_country')) open @endif>
                        <summary class="cursor-pointer text-sm font-medium text-ink">{{ $records ? 'Add another tie, or one we missed' : 'Where in Africa did you study, grow up or work?' }}</summary>
                        <div class="mt-4 grid gap-5 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="tie_institution" class="field-label">University or institution <span class="font-normal normal-case">(if any)</span></label>
                                <input id="tie_institution" name="tie_institution" type="text" autocomplete="off" list="african-institutions" placeholder="Start typing, e.g. University of Port Harcourt" value="{{ old('tie_institution') }}" class="input" data-institution-search="{{ route('join.institutions') }}">
                                <datalist id="african-institutions"></datalist>
                            </div>
                            <div>
                                <label for="tie_country" class="field-label">Country</label>
                                <select id="tie_country" name="tie_country" class="input {{ $err('tie_country') }}">
                                    <option value="">Choose a country</option>
                                    @foreach (Countries::african() as $code => $label)
                                        <option value="{{ $code }}" @selected(old('tie_country') === $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="tie_basis" class="field-label">How are you connected?</label>
                                <select id="tie_basis" name="tie_basis" class="input {{ $err('tie_basis') }}">
                                    @foreach ([TieBasis::Education->value => 'I studied there', TieBasis::BirthOrUpbringing->value => 'I was born or grew up there', TieBasis::AffiliationHistory->value => 'I worked there'] as $value => $label)
                                        <option value="{{ $value }}" @selected(old('tie_basis') === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('tie_basis')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                            <div class="sm:col-span-2">
                                <label for="tie_url" class="field-label">A link that shows it <span class="font-normal normal-case">(optional, speeds up review)</span></label>
                                <input id="tie_url" name="tie_url" type="url" inputmode="url" placeholder="Your LinkedIn profile, CV or personal website" value="{{ old('tie_url') }}" class="input {{ $err('tie_url') }}">
                                @error('tie_url')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            </div>
                        </div>
                    </details>
                    @error('tie_country')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                </fieldset>

                {{-- 2. Now --}}
                <fieldset>
                    <legend class="font-serif text-xl font-semibold text-ink">2. Where you are now</legend>
                    <div class="mt-4 grid gap-5 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="name" class="field-label">Your name, as it appears at work</label>
                            <input id="name" name="name" type="text" required value="{{ old('name', $identity['name']) }}" class="input {{ $err('name') }}">
                            @error('name')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="organization" class="field-label">University or employer</label>
                            <input id="organization" name="organization" type="text" value="{{ old('organization', $best['current']['organization'] ?? '') }}" class="input {{ $err('organization') }}" @unless (old('organization')) data-filled="auto" @endunless>
                            @error('organization')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="role" class="field-label">Position</label>
                            <input id="role" name="role" type="text" list="positions" placeholder="e.g. PhD student" value="{{ old('role', $best['current']['role'] ?? '') }}" class="input {{ $err('role') }}">
                            <datalist id="positions">
                                @foreach (['PhD student', 'Master’s student', 'Postdoctoral researcher', 'Research scientist', 'Lecturer', 'Assistant Professor', 'Associate Professor', 'Professor'] as $p)
                                    <option value="{{ $p }}">
                                @endforeach
                            </datalist>
                            @error('role')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="country" class="field-label">Country</label>
                            <select id="country" name="country" class="input {{ $err('country') }}" @unless (old('country')) data-filled="auto" @endunless>
                                <option value="">Choose a country</option>
                                @foreach (Countries::all() as $code => $label)
                                    @unless (Countries::isAfrican($code))
                                        <option value="{{ $code }}" @selected(old('country', $best['current']['country'] ?? '') === $code)>{{ $label }}</option>
                                    @endunless
                                @endforeach
                            </select>
                            @error('country')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="role_url" class="field-label">Staff or lab page <span class="font-normal normal-case">(optional)</span></label>
                            <input id="role_url" name="role_url" type="url" inputmode="url" placeholder="https://" value="{{ old('role_url') }}" class="input {{ $err('role_url') }}">
                            @error('role_url')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                {{-- 3. More --}}
                <fieldset>
                    <legend class="font-serif text-xl font-semibold text-ink">3. Your profile</legend>
                    <div class="mt-4 grid gap-5">
                        <div>
                            <label for="fields" class="field-label">Research fields <span class="font-normal normal-case">(optional)</span></label>
                            <input id="fields" name="fields" type="text" placeholder="e.g. Software engineering, Mining software repositories" value="{{ old('fields', implode(', ', $best['fields'] ?? [])) }}" class="input" @unless (old('fields')) data-filled="auto" @endunless>
                        </div>
                        <div class="rounded-md border border-line p-4">
                            <p class="field-label">Photo <span class="font-normal normal-case">(optional)</span></p>
                            @if ($identity['picture'])
                                <label class="flex items-center gap-3 text-sm text-body">
                                    <input type="checkbox" name="use_photo" value="1" class="accent-forest-700" @checked(old('use_photo', $errors->any() ? null : '1'))>
                                    <img src="{{ $identity['picture'] }}" alt="" referrerpolicy="no-referrer" class="size-10 rounded-full object-cover">
                                    Use my LinkedIn photo
                                </label>
                                <p class="mt-3 text-xs text-muted">Or upload a different one:</p>
                            @endif
                            <input name="photo_file" type="file" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm text-body file:mr-3 file:rounded-md file:border-0 file:bg-forest-50 file:px-3 file:py-2 file:text-forest-800 {{ $err('photo_file') }}">
                            @error('photo_file')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                            <p class="mt-1 text-xs text-muted">JPG, PNG or WebP, up to 5 MB. We remove hidden data such as location before storing it.</p>
                        </div>
                        <div>
                            <label for="notes" class="field-label">Anything else? <span class="font-normal normal-case">(optional)</span></label>
                            <textarea id="notes" name="notes" rows="3" class="input" placeholder="For example, your degree and years if they are not shown above.">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </fieldset>

                <div class="space-y-4 border-t border-line pt-6">
                    <label class="flex items-start gap-2 text-sm text-body">
                        <input type="checkbox" name="confirm" value="1" class="mt-0.5 accent-forest-700" @checked(old('confirm'))>
                        <span>These details are about me and are correct. I would like to be listed in the public directory once a maintainer has checked them.</span>
                    </label>
                    @error('confirm')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
                    <button type="submit" class="btn-primary px-6">Submit for review</button>
                </div>
            </div>

            <aside class="lg:col-span-4">
                <div class="card space-y-3 p-6 text-sm leading-relaxed lg:sticky lg:top-24">
                    <h2 class="font-sans text-sm font-semibold text-ink">What happens next</h2>
                    <ol class="list-decimal space-y-2 pl-5 text-body">
                        <li>A maintainer checks your tie and your current role.</li>
                        <li>Your profile goes live with its sources listed.</li>
                        <li>You can ask for a correction or removal at any time.</li>
                    </ol>
                    <p class="text-muted">We list only public professional information. <a href="{{ route('privacy') }}" class="link">Privacy notice</a></p>
                </div>
            </aside>
        </form>
    </div>
</x-catalog::layouts.app>
