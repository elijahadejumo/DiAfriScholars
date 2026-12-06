@php
    use Illuminate\Support\Str;
    use Modules\Scholars\Support\Countries;

    $s = $scholar;
    $ref = fn (array $keys) => collect($keys)
        ->map(fn ($k) => '<a href="#source-'.e($k).'" class="ml-0.5 align-super text-[0.65rem] font-semibold text-ocean-600 hover:underline">['.e($k).']</a>')
        ->implode('');
    $correct = route('contribute.form', ['scholar' => $s->slug, 'kind' => 'update']);
@endphp

<x-catalog::layouts.app :title="$s->name" :description="$s->rank.', '.$s->organization.'. Profile with public sources.'">
    <section class="border-b border-line bg-mist">
        <div class="container-page py-10 lg:py-14">
            <nav class="text-sm text-muted" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-forest-700">Home</a>
                <span class="mx-1.5">/</span>
                <a href="{{ route('scholars.index') }}" class="hover:text-forest-700">Directory</a>
                <span class="mx-1.5">/</span>
                <span class="text-ink">{{ $s->name }}</span>
            </nav>

            <div class="mt-6 flex flex-col gap-6 sm:flex-row sm:items-center">
                <x-catalog::avatar :scholar="$s" size="xl" />
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-3xl font-semibold sm:text-4xl">{{ $s->name }}</h1>
                        <x-catalog::track-badge :track="$s->track" />
                    </div>
                    <p class="mt-2 text-lg text-ink">
                        {{ $s->rank }}@if ($s->unit), {{ $s->unit }}@endif{!! $ref($s->current_evidence) !!}
                    </p>
                    <p class="text-body">{{ $s->organization }} · {{ $s->country_name }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($home = ($s->links['homepage'] ?? null))
                        <a href="{{ $home }}" class="btn-secondary" rel="noopener">Homepage</a>
                    @endif
                    @if ($s->orcid)
                        <a href="https://orcid.org/{{ $s->orcid }}" class="btn-secondary" rel="noopener">ORCID</a>
                    @endif
                    @if ($s->openalex)
                        <a href="https://openalex.org/authors/{{ $s->openalex }}" class="btn-secondary" rel="noopener">OpenAlex</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <div class="container-page grid gap-12 py-12 lg:grid-cols-12">
        <div class="space-y-10 lg:col-span-7">
            <section aria-labelledby="tie">
                <h2 id="tie" class="text-xl font-semibold">African tie</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($s->tie_countries as $code)
                        <a href="{{ route('country.show', strtolower($code)) }}" class="chip font-medium text-forest-800">{{ Countries::name($code) }}</a>
                    @endforeach
                </div>
                <ul class="mt-4 space-y-1 text-sm text-body">
                    @foreach ($s->tieBases() as $basis)
                        <li>{{ $basis->label() }}{!! $ref($s->tie_evidence) !!}</li>
                    @endforeach
                </ul>
            </section>

            @if ($s->fields || $s->disciplines)
                <section aria-labelledby="fields">
                    <h2 id="fields" class="text-xl font-semibold">Fields</h2>
                    @if ($s->disciplines)
                        <p class="mt-3 text-sm text-body">
                            @foreach ($s->disciplines as $d)
                                <a href="{{ route('discipline.show', $d) }}" class="font-medium text-forest-700 hover:underline hover:underline-offset-4">{{ \Modules\Scholars\Support\Disciplines::label($d) }}</a>@if (! $loop->last)<span class="mx-1.5 text-line">·</span>@endif
                            @endforeach
                        </p>
                    @endif
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($s->fields as $f)
                            <a href="{{ route('field.show', Str::slug($f)) }}" class="chip">{{ $f }}</a>
                        @endforeach
                    </div>
                    @if ($s->works_count)
                        <p class="mt-3 text-sm text-muted">{{ number_format($s->works_count) }} works indexed. Publication lists live on ORCID and OpenAlex.</p>
                    @endif
                </section>
            @endif

            @if ($s->education)
                <section aria-labelledby="education">
                    <h2 id="education" class="text-xl font-semibold">Education</h2>
                    <ol class="mt-4 divide-y divide-line border-y border-line">
                        @foreach ($s->education as $ed)
                            <li class="flex items-baseline justify-between gap-4 py-3 text-sm">
                                <span>
                                    <span class="font-semibold text-ink">{{ $ed['degree'] }}</span>,
                                    {{ $ed['institution'] }} · {{ Countries::name($ed['country'] ?? null) }}{!! $ref($ed['evidence'] ?? []) !!}
                                </span>
                                @if (! empty($ed['year']))<span class="text-muted tabular-nums">{{ $ed['year'] }}</span>@endif
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if ($s->openToSignals())
                <section aria-labelledby="open">
                    <h2 id="open" class="text-xl font-semibold">Open to</h2>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($s->openToSignals() as $o)
                            <span class="tag bg-forest-50 px-3 py-1 text-sm text-forest-800 ring-1 ring-forest-100">{{ $o->label() }}</span>
                        @endforeach
                    </div>
                    @includeIf('connect::partials.profile-extra', ['scholar' => $s])
                </section>
            @endif

            @if ($features->isNotEmpty())
                <section aria-labelledby="featured">
                    <h2 id="featured" class="text-xl font-semibold">Featured</h2>
                    @foreach ($features as $f)
                        <a href="{{ route('featured.show', $f->month) }}" class="card mt-4 block p-5 hover:border-forest-200">
                            <p class="text-xs text-muted">Scholar of the Month · {{ $f->month_label }}</p>
                            <p class="mt-1 font-serif text-lg font-semibold text-ink">{{ $f->headline }}</p>
                        </a>
                    @endforeach
                </section>
            @endif
        </div>

        <aside class="lg:col-span-5">
            <section class="card" aria-labelledby="sources">
                <div class="border-b border-line px-6 py-4">
                    <h2 id="sources" class="font-sans text-sm font-semibold text-ink">Sources for this profile</h2>
                    <p class="mt-1 text-xs text-muted">Each claim above cites one of these public pages, with the exact text found there.</p>
                </div>
                <ol class="divide-y divide-line">
                    @foreach ($s->sources() as $src)
                        <li id="source-{{ $src['key'] }}" class="px-6 py-4 target:bg-ocean-50">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="font-semibold text-ocean-600">[{{ $src['key'] }}]</span>
                                <span class="tag bg-mist text-muted">{{ Str::ucfirst($src['supports']) }}</span>
                            </div>
                            <blockquote class="mt-2 font-serif text-[0.95rem] text-ink italic">“{{ $src['quote'] }}”</blockquote>
                            <a href="{{ $src['url'] }}" class="mt-2 block truncate text-sm text-ocean-600 hover:underline" rel="noopener nofollow">{{ preg_replace('#^https?://#', '', $src['url']) }}</a>
                            <p class="mt-1 text-xs text-muted">Retrieved {{ \Carbon\Carbon::parse($src['retrieved'])->format('j M Y') }}</p>
                        </li>
                    @endforeach
                </ol>
                @if ($s->photo_path)
                    <p class="border-t border-line px-6 py-3 text-xs text-muted">Photo supplied with a submission and approved by a maintainer.</p>
                @elseif ($s->photo_url)
                    <p class="border-t border-line px-6 py-3 text-xs text-muted">
                        Photo shown from
                        <a href="{{ $s->photo_source ?: $s->photo_url }}" class="text-ocean-600 hover:underline" rel="noopener nofollow">{{ preg_replace('/^www\./', '', parse_url($s->photo_source ?: $s->photo_url, PHP_URL_HOST)) }}</a>.
                        It is not stored here.
                    </p>
                @endif
                <dl class="grid grid-cols-2 gap-4 border-t border-line bg-mist px-6 py-4 text-xs">
                    <div>
                        <dt class="text-muted">Last verified</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ $s->last_verified->format('j F Y') }}</dd>
                    </div>
                    <div>
                        <dt class="text-muted">Verified by</dt>
                        <dd class="mt-0.5 font-medium text-ink">{{ match ($s->verification_method) {
                            'pipeline_and_human' => 'Evidence checks and human review',
                            'contribution' => 'Contribution and review',
                            'self_claimed' => 'Claimed by the scholar',
                            default => $s->verification_method,
                        } }}</dd>
                    </div>
                </dl>
            </section>

            <p class="mt-5 text-sm text-muted">
                Is something wrong, or is this you and you would like it removed?
                <a href="{{ $correct }}" class="link">Correct or remove this profile</a>.
                Requests are handled privately, and removals are permanent.
            </p>
        </aside>
    </div>
</x-catalog::layouts.app>
