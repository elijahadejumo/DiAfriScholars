@php
    use Modules\Scholars\Enums\OpenTo;
    use Modules\Scholars\Enums\Track;
    use Modules\Scholars\Support\Countries;
    use Modules\Scholars\Support\Disciplines;

    $labels = [
        'q' => fn ($v) => '“'.$v.'”',
        'track' => fn ($v) => Track::tryFrom($v)?->label() ?? $v,
        'discipline' => fn ($v) => Disciplines::label($v) ?? $v,
        'field' => fn ($v) => $v,
        'country' => fn ($v) => 'Based in '.Countries::name($v),
        'tie' => fn ($v) => 'Tie: '.Countries::name($v),
        'studied' => fn ($v) => 'Studied in '.Countries::name($v),
        'open_to' => fn ($v) => 'Open to '.strtolower(OpenTo::tryFrom($v)?->label() ?? $v),
    ];
    $removable = array_diff_key($filters, array_flip($fixed));
    $shown = fn (string $key) => ! in_array($key, $fixed, true);
@endphp

<x-catalog::layouts.app :title="$heading['title']">
    <section class="border-b border-line bg-mist">
        <div class="container-page py-10 lg:py-12">
            <nav class="text-sm text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-forest-700">Home</a>
                <span class="mx-1.5">/</span>
                <span class="text-ink">{{ $heading['eyebrow'] }}</span>
            </nav>
            <h1 class="mt-3 text-3xl font-semibold sm:text-4xl">{{ $heading['title'] }}</h1>
            <p class="mt-3 max-w-2xl text-body">{{ $heading['lede'] }}</p>
        </div>
    </section>

    <div class="container-page grid gap-10 py-10 lg:grid-cols-12">
        {{-- Filters --}}
        <aside class="lg:col-span-3" aria-label="Filters">
            {{-- Open by default so filters work without JavaScript; app.js folds it on small screens. --}}
            <details class="group lg:sticky lg:top-24" data-filters open>
                <summary class="flex cursor-pointer list-none items-center justify-between rounded-md border border-line bg-white px-4 py-3 text-sm font-medium text-ink lg:hidden [&::-webkit-details-marker]:hidden">
                    <span>Filters @if (count($removable))<span class="ml-1 rounded-full bg-forest-50 px-2 py-0.5 text-xs text-forest-800">{{ count($removable) }} active</span>@endif</span>
                    <svg class="size-4 transition-transform group-open:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
                </summary>
            <form action="{{ url()->current() }}" method="get" class="mt-4 space-y-5 lg:mt-0">
                <div>
                    <label for="q" class="field-label">Search</label>
                    <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Name, institution, field, university attended" class="input">
                </div>

                @if ($shown('track'))
                    <div>
                        <label for="track" class="field-label">Career stage</label>
                        <select id="track" name="track" class="input">
                            <option value="">All</option>
                            @foreach (Track::cases() as $t)
                                <option value="{{ $t->value }}" @selected(($filters['track'] ?? '') === $t->value)>{{ $t->label() }} ({{ $stats['tracks'][$t->value] ?? 0 }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($shown('discipline'))
                    <div>
                        <label for="discipline" class="field-label">Discipline</label>
                        <select id="discipline" name="discipline" class="input">
                            <option value="">All</option>
                            @foreach (Disciplines::byArea() as $area => $list)
                                <optgroup label="{{ Disciplines::AREAS[$area] }}">
                                    @foreach ($list as $slug => $label)
                                        <option value="{{ $slug }}" @selected(($filters['discipline'] ?? '') === $slug)>{{ $label }} ({{ $stats['disciplines'][$slug] ?? 0 }})</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($shown('field'))
                    <div>
                        <label for="field" class="field-label">Field</label>
                        <select id="field" name="field" class="input">
                            <option value="">All</option>
                            @foreach (collect($stats['fields'])->sortKeys() as $f => $n)
                                <option value="{{ $f }}" @selected(($filters['field'] ?? '') === $f)>{{ $f }} ({{ $n }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($shown('tie'))
                    <div>
                        <label for="tie" class="field-label">African tie</label>
                        <select id="tie" name="tie" class="input">
                            <option value="">Any country</option>
                            @foreach (collect($stats['tie_countries'])->sortKeysUsing(fn ($a, $b) => strcmp(Countries::name($a), Countries::name($b))) as $c => $n)
                                <option value="{{ $c }}" @selected(strtoupper($filters['tie'] ?? '') === $c)>{{ Countries::name($c) }} ({{ $n }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($shown('studied') && $stats['studied_countries'])
                    <div>
                        <label for="studied" class="field-label">Studied in</label>
                        <select id="studied" name="studied" class="input">
                            <option value="">Any country</option>
                            @foreach (collect($stats['studied_countries'])->sortKeysUsing(fn ($a, $b) => strcmp(Countries::name($a), Countries::name($b))) as $c => $n)
                                <option value="{{ $c }}" @selected(strtoupper($filters['studied'] ?? '') === $c)>{{ Countries::name($c) }} ({{ $n }})</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-muted">A degree from a university in this country.</p>
                    </div>
                @endif

                @if ($shown('country'))
                    <div>
                        <label for="country" class="field-label">Based in</label>
                        <select id="country" name="country" class="input">
                            <option value="">Any country</option>
                            @foreach (collect($stats['host_countries'])->sortKeysUsing(fn ($a, $b) => strcmp(Countries::name($a), Countries::name($b))) as $c => $n)
                                <option value="{{ $c }}" @selected(strtoupper($filters['country'] ?? '') === $c)>{{ Countries::name($c) }} ({{ $n }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($shown('open_to'))
                    <fieldset>
                        <legend class="field-label">Open to</legend>
                        <div class="space-y-1.5">
                            <label class="flex items-center gap-2 text-sm text-body">
                                <input type="radio" name="open_to" value="" class="accent-forest-700" @checked(empty($filters['open_to']))> Anything
                            </label>
                            @foreach (OpenTo::cases() as $o)
                                <label class="flex items-center gap-2 text-sm text-body">
                                    <input type="radio" name="open_to" value="{{ $o->value }}" class="accent-forest-700" @checked(($filters['open_to'] ?? '') === $o->value)> {{ $o->label() }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <div class="flex gap-2 pt-1">
                    <button type="submit" class="btn-primary flex-1">Apply filters</button>
                    @if ($removable)
                        <a href="{{ url()->current() }}" class="btn-secondary">Reset</a>
                    @endif
                </div>
            </form>
            </details>
        </aside>

        {{-- Results --}}
        <div class="min-w-0 lg:col-span-9">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-muted" aria-live="polite">
                    <strong class="font-semibold text-ink">{{ number_format($scholars->total()) }}</strong>
                    {{ Str::plural('researcher', $scholars->total()) }}
                </p>
                <a href="{{ route('data.index') }}" class="text-sm text-ocean-600 hover:text-ocean-700">Download the dataset</a>
            </div>

            @if ($removable)
                <ul class="mt-4 flex flex-wrap gap-2" aria-label="Active filters">
                    @foreach ($removable as $key => $value)
                        <li>
                            <a href="{{ url()->current().'?'.http_build_query(array_diff_key($removable, [$key => 1])) }}"
                               class="inline-flex items-center gap-1.5 rounded-full bg-forest-50 py-1 pr-2 pl-3 text-sm text-forest-800 ring-1 ring-forest-100 hover:bg-forest-100"
                               aria-label="Remove filter {{ $labels[$key]($value) }}">
                                {{ $labels[$key]($value) }}
                                <svg class="size-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="mt-5">
                @if ($scholars->isEmpty())
                    <div class="card px-6 py-16 text-center">
                        <p class="font-serif text-xl text-ink">No researchers match these filters yet.</p>
                        <p class="mt-2 text-sm text-muted">Try fewer filters, or <a href="{{ route('contribute') }}" class="link">suggest someone who belongs here</a>.</p>
                    </div>
                @else
                    @include('catalog::partials.scholar-table', ['scholars' => $scholars])
                    <div class="mt-6">{{ $scholars->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-catalog::layouts.app>
