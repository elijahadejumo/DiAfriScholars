@php
    use Illuminate\Support\Facades\Route;
    use Illuminate\Support\Str;
    use Modules\Scholars\Enums\OpenTo;
    use Modules\Scholars\Enums\Track;
    use Modules\Scholars\Support\Countries;
    use Modules\Scholars\Support\Disciplines;

    $fmt = fn (int $n) => number_format($n);
    $dCount = fn (string $slug) => $stats['disciplines'][$slug] ?? 0;
    // The Connect module owns "open to"; fall back to the directory filter without it.
    $hasConnect = Route::has('connect.index');
    $connectList = $hasConnect ? route('connect.index') : route('scholars.index');
    $connectOpen = $hasConnect && app(\Modules\Connect\Services\OrcidSignIn::class)->configured();
    $connectLink = fn (string $o) => $hasConnect ? route('connect.index', ['open_to' => $o]) : route('scholars.index', ['open_to' => $o]);
    // Two disciplines from each area, so the hero shows the catalog's full breadth.
    $topDisciplines = collect(Disciplines::byArea())
        ->flatMap(fn ($list) => collect($list)->sortByDesc(fn ($label, $slug) => $dCount($slug))->take(2))
        ->all();
    $tieMax = max($stats['tie_countries'] ?: [1]);
    $hostMax = max($stats['host_countries'] ?: [1]);
@endphp

<x-catalog::layouts.app>

    {{-- ============ Hero: search first, then the headline counts ============ --}}
    <section class="relative overflow-hidden border-b border-line">
        <div class="pointer-events-none absolute inset-0 -z-10 bg-[radial-gradient(60rem_30rem_at_85%_-10%,var(--color-forest-50),transparent_70%)]"></div>
        <div class="container-page grid gap-12 py-14 lg:grid-cols-12 lg:items-center lg:gap-12 lg:py-20 xl:py-24">
            <div class="lg:col-span-6">
                <p class="eyebrow">The open directory of the African research diaspora</p>
                <h1 class="mt-5 text-4xl leading-[1.08] font-semibold sm:text-5xl lg:text-[3.25rem] xl:text-[3.5rem]">
                    African researchers and scientists abroad, at every career stage.
                </h1>
                <p class="mt-6 max-w-2xl text-lg leading-relaxed text-body">
                    Faculty, research scientists, industry researchers, postdocs and doctoral researchers working outside Africa. Every entry links to the public evidence behind it.
                </p>

                <form action="{{ route('scholars.index') }}" method="get" role="search" class="mt-9 max-w-2xl">
                    <label for="hero-q" class="sr-only">Search the directory</label>
                    <div class="flex flex-col gap-2 rounded-xl border border-line bg-white p-2 shadow-[0_1px_2px_rgba(20,33,28,.04),0_8px_24px_-12px_rgba(20,33,28,.12)] sm:flex-row lg:flex-col xl:flex-row">
                        <div class="relative flex-1">
                            <svg class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="6.5"/><path stroke-linecap="round" d="m16 16 4 4"/></svg>
                            <input id="hero-q" name="q" type="search" placeholder="Name, institution or field"
                                   class="h-12 w-full rounded-lg border-0 bg-transparent pr-3 pl-11 text-base text-ink placeholder:text-muted/70 focus:ring-0 focus:outline-none">
                        </div>
                        <label for="hero-track" class="sr-only">Career stage</label>
                        <select id="hero-track" name="track" class="h-12 rounded-lg border-0 bg-mist px-3 text-sm text-ink focus:ring-2 focus:ring-forest-100 focus:outline-none sm:w-44 lg:w-full xl:w-44">
                            <option value="">All career stages</option>
                            @foreach (Track::cases() as $t)
                                <option value="{{ $t->value }}">{{ $t->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-primary h-12 px-6">Search</button>
                    </div>
                </form>

                <div class="mt-6 flex flex-wrap items-center gap-2">
                    <span class="mr-1 text-sm text-muted">Browse:</span>
                    @foreach ($topDisciplines as $slug => $label)
                        <a href="{{ route('discipline.show', $slug) }}" class="chip">{{ $label }}</a>
                    @endforeach
                    <a href="{{ route('fields.index') }}" class="text-sm text-ocean-600 hover:text-ocean-700">All disciplines →</a>
                </div>

                <a href="{{ route('join.start') }}" class="group mt-8 flex max-w-2xl items-center gap-4 rounded-xl border border-forest-200 bg-forest-50 px-5 py-4 transition-colors hover:border-forest-400">
                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-forest-700 text-lg text-white" aria-hidden="true">+</span>
                    <span class="flex-1">
                        <span class="block font-semibold text-ink">Are you a researcher with ties to Africa?</span>
                        <span class="block text-sm text-body">PhD student to professor: join in about a minute with LinkedIn or ORCID.</span>
                    </span>
                    <span class="font-medium text-forest-700 transition-transform group-hover:translate-x-0.5">Join →</span>
                </a>
            </div>

            <aside class="lg:col-span-6 xl:pl-6" aria-label="Directory at a glance">
                <figure class="card overflow-hidden shadow-[0_1px_2px_rgba(20,33,28,.03),0_12px_32px_-16px_rgba(20,33,28,.14)]">
                    <div class="px-5 pt-5 pb-4 sm:px-6 sm:pt-6">
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                            <figcaption class="text-xs font-semibold tracking-[0.14em] text-ink uppercase">Where the diaspora works</figcaption>
                            <div class="flex items-center gap-4 text-xs text-muted" aria-hidden="true">
                                <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-forest-600"></span>African tie</span>
                                <span class="inline-flex items-center gap-1.5"><span class="size-2 rounded-full bg-ocean-500"></span>Based in</span>
                            </div>
                        </div>
                        <x-catalog::dot-map region="world" class="mt-5"
                            :primary="$stats['tie_countries']" :secondary="$stats['host_countries']" :flows="$stats['flows']"
                            :label="'World map: researchers with ties to '.count($stats['tie_countries']).' African countries, working in '.count($stats['host_countries']).' countries.'" />
                    </div>
                    <dl class="grid grid-cols-2 gap-px border-t border-line bg-line sm:grid-cols-4 lg:grid-cols-2 xl:grid-cols-4">
                        @foreach ([
                            ['Researchers', $stats['scholars'], route('scholars.index')],
                            ['Institutions', $stats['organizations'], route('scholars.index')],
                            ['Host countries', count($stats['host_countries']), route('countries.index').'#host'],
                            ['African countries', count($stats['tie_countries']), route('countries.index')],
                        ] as [$label, $value, $href])
                            <a href="{{ $href }}" class="group bg-white px-5 py-4 transition-colors hover:bg-forest-50/60 sm:px-6">
                                <dt class="text-xs text-muted">{{ $label }}</dt>
                                <dd class="mt-0.5 font-serif text-3xl font-semibold text-ink tabular-nums group-hover:text-forest-800">{{ $fmt($value) }}</dd>
                            </a>
                        @endforeach
                    </dl>
                    <div class="flex items-center justify-between gap-4 border-t border-line bg-mist px-5 py-3 text-xs text-muted sm:px-6">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="size-1.5 rounded-full bg-forest-500"></span>
                            Rechecked against OpenAlex and ORCID
                        </span>
                        <a href="{{ route('data.index') }}" class="font-medium text-ocean-600 hover:text-ocean-700">Open data →</a>
                    </div>
                </figure>

                <ul class="mt-6 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                    @foreach ([
                        ['Open', 'Code and data openly licensed'],
                        ['Every career stage', 'Not only professors'],
                        ['Evidence-backed', 'Sources on every profile'],
                        ['Always current', 'Rechecked on a schedule'],
                    ] as [$k, $v])
                        <li class="flex gap-2.5">
                            <svg class="mt-0.5 size-4 shrink-0 text-forest-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 0 1 0 1.4l-7.5 7.5a1 1 0 0 1-1.4 0L3.3 9.7a1 1 0 1 1 1.4-1.4l3.8 3.8 6.8-6.8a1 1 0 0 1 1.4 0Z" clip-rule="evenodd"/></svg>
                            <span><strong class="font-semibold text-ink">{{ $k }}.</strong> <span class="text-muted">{{ $v }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </aside>
        </div>
    </section>

    {{-- ============ Scholar of the Month ============ --}}
    @if ($feature)
        @php($fs = $feature->scholar)
        <section class="border-b border-line" aria-labelledby="sotm-title">
            <div class="container-page py-16 lg:py-20">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p class="eyebrow">Scholar of the Month · {{ $feature->month_label }}</p>
                        @if ($feature->theme)
                            <p class="mt-2 text-sm text-muted">{{ $feature->theme }}</p>
                        @endif
                    </div>
                    <a href="{{ route('featured.index') }}" class="text-sm font-medium text-ocean-600 hover:text-ocean-700">All features →</a>
                </div>

                <div class="mt-8 grid gap-10 lg:grid-cols-12">
                    <article class="lg:col-span-7 xl:col-span-8">
                        <h2 id="sotm-title" class="text-3xl leading-tight font-semibold sm:text-4xl">
                            <a href="{{ route('featured.show', $feature->month) }}" class="hover:text-forest-800">{{ $feature->headline }}</a>
                        </h2>
                        <p class="mt-5 max-w-2xl text-lg leading-relaxed">{{ $feature->summary }}</p>

                        @if ($qa = ($feature->qa[0] ?? null))
                            <figure class="mt-8 max-w-2xl border-l-2 border-forest-500 pl-6">
                                <p class="text-sm font-medium text-muted">{{ $qa['q'] }}</p>
                                <blockquote class="mt-2 font-serif text-xl leading-relaxed text-ink italic">“{{ $qa['a'] }}”</blockquote>
                                <figcaption class="mt-3 text-sm text-muted">— {{ $fs->name }}</figcaption>
                            </figure>
                        @endif

                        <div class="mt-8 flex flex-wrap gap-3">
                            <a href="{{ route('featured.show', $feature->month) }}" class="btn-primary">Read the feature</a>
                            <a href="{{ route('scholars.show', $fs) }}" class="btn-secondary">View profile</a>
                        </div>
                    </article>

                    <aside class="lg:col-span-5 xl:col-span-4">
                        <div class="card p-6">
                            <div class="flex items-center gap-4">
                                <x-catalog::avatar :scholar="$fs" size="lg" />
                                <div>
                                    <p class="font-serif text-xl font-semibold text-ink">{{ $fs->name }}</p>
                                    <x-catalog::track-badge :track="$fs->track" class="mt-1" />
                                </div>
                            </div>
                            <dl class="mt-6 space-y-3 text-sm">
                                <div><dt class="text-muted">Position</dt><dd class="text-ink">{{ $fs->rank }}, {{ $fs->organization }}</dd></div>
                                <div><dt class="text-muted">Based in</dt><dd class="text-ink">{{ $fs->country_name }}</dd></div>
                                <div><dt class="text-muted">African tie</dt><dd class="text-ink">{{ implode(', ', $fs->tie_country_names) }}</dd></div>
                            </dl>
                            <div class="mt-5 flex flex-wrap gap-1.5">
                                @foreach ($fs->fields ?? [] as $f)
                                    <span class="tag bg-mist text-body">{{ $f }}</span>
                                @endforeach
                            </div>
                            <p class="mt-6 border-t border-line pt-4 text-xs text-muted">
                                @if ($feature->approved_at)
                                    Text approved by {{ Str::before($fs->name, ' ') }} on {{ $feature->approved_at->format('j F Y') }}.
                                @else
                                    Legacy feature, written from cited published sources.
                                @endif
                            </p>
                        </div>
                    </aside>
                </div>

                @if ($pastFeatures->isNotEmpty())
                    <div class="mt-14">
                        <h3 class="font-sans text-xs font-semibold tracking-[0.14em] text-muted uppercase">Previously featured</h3>
                        <div class="mt-4 grid gap-4 md:grid-cols-3">
                            @foreach ($pastFeatures as $pf)
                                <a href="{{ route('featured.show', $pf->month) }}" class="card group p-5 transition-colors hover:border-forest-200">
                                    <p class="text-xs text-muted">{{ $pf->month_label }}</p>
                                    <p class="mt-2 font-serif text-lg leading-snug font-semibold text-ink group-hover:text-forest-800">{{ $pf->headline }}</p>
                                    <p class="mt-3 text-sm text-muted">{{ $pf->scholar->name }} · {{ $pf->scholar->organization }}</p>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- ============ Browse by career stage ============ --}}
    <section class="border-b border-line bg-mist" aria-labelledby="stages-title">
        <div class="container-page py-16 lg:py-20">
            <div class="max-w-2xl">
                <p class="eyebrow">Career stages</p>
                <h2 id="stages-title" class="mt-3 text-3xl font-semibold">Not only professors</h2>
                <p class="mt-3 text-body">The directory covers the whole research career, from doctoral researchers to emeritus faculty.</p>
            </div>
            <div class="mt-10 grid gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-2 lg:grid-cols-3">
                @foreach (Track::cases() as $t)
                    <a href="{{ route('scholars.index', ['track' => $t->value]) }}" class="group flex flex-col bg-white p-6 transition-colors hover:bg-forest-50/50">
                        <div class="flex items-baseline justify-between gap-4">
                            <h3 class="font-serif text-xl font-semibold group-hover:text-forest-800">{{ $t->label() }}</h3>
                            <span class="font-serif text-2xl text-forest-700 tabular-nums">{{ $fmt($stats['tracks'][$t->value] ?? 0) }}</span>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed text-muted">{{ $t->description() }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ Index: fields, African ties, host countries ============ --}}
    <section class="border-b border-line" aria-labelledby="index-title">
        <div class="container-page py-16 lg:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="max-w-2xl">
                    <p class="eyebrow">Browse the catalog</p>
                    <h2 id="index-title" class="mt-3 text-3xl font-semibold">By discipline and by country</h2>
                </div>
            </div>

            <div class="mt-10 grid gap-12 lg:grid-cols-12">
                <figure class="card p-5 sm:p-6 lg:col-span-5">
                    <div class="flex items-center justify-between gap-4">
                        <figcaption class="text-xs font-semibold tracking-[0.14em] text-ink uppercase">Documented African ties</figcaption>
                        <span class="flex items-center gap-1.5 text-xs text-muted" aria-hidden="true">
                            Fewer
                            <span class="flex gap-0.5"><span class="size-2 rounded-full bg-forest-600/45"></span><span class="size-2 rounded-full bg-forest-600/70"></span><span class="size-2 rounded-full bg-forest-600"></span></span>
                            More
                        </span>
                    </div>
                    <x-catalog::dot-map region="africa" class="mx-auto mt-4 max-w-md"
                        :primary="$stats['tie_countries']"
                        :label="'Map of Africa shading the '.count($stats['tie_countries']).' countries researchers in the directory have a documented tie to.'" />
                    <p class="mt-3 text-xs text-muted">All 54 African countries are in scope. The launch focus is researchers with a Nigerian tie.</p>
                </figure>

                <div class="lg:col-span-4">
                    <div class="flex items-baseline justify-between border-b border-ink pb-2">
                        <h3 class="font-sans text-sm font-semibold text-ink">African tie</h3>
                        <a href="{{ route('countries.index') }}" class="text-sm text-ocean-600 hover:text-ocean-700">All →</a>
                    </div>
                    <ul>
                        @foreach (array_slice($stats['tie_countries'], 0, 8, true) as $code => $count)
                            <li class="border-b border-line">
                                <a href="{{ route('country.show', strtolower($code)) }}" class="group block py-2.5 text-sm">
                                    <span class="flex items-baseline justify-between">
                                        <span class="text-ink group-hover:text-forest-800">{{ Countries::name($code) }}</span>
                                        <span class="text-muted tabular-nums">{{ $count }}</span>
                                    </span>
                                    <span class="mt-1.5 block h-1 rounded-full bg-forest-50">
                                        <span class="block h-1 rounded-full bg-forest-500" style="width: {{ max(4, round($count / $tieMax * 100)) }}%"></span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="lg:col-span-3">
                    <div class="flex items-baseline justify-between border-b border-ink pb-2">
                        <h3 class="font-sans text-sm font-semibold text-ink">Where they work</h3>
                        <a href="{{ route('countries.index') }}#host" class="text-sm text-ocean-600 hover:text-ocean-700">All →</a>
                    </div>
                    <ul>
                        @foreach (array_slice($stats['host_countries'], 0, 8, true) as $code => $count)
                            <li class="border-b border-line">
                                <a href="{{ route('scholars.index', ['country' => $code]) }}" class="group block py-2.5 text-sm">
                                    <span class="flex items-baseline justify-between">
                                        <span class="text-ink group-hover:text-ocean-700">{{ Countries::name($code) }}</span>
                                        <span class="text-muted tabular-nums">{{ $count }}</span>
                                    </span>
                                    <span class="mt-1.5 block h-1 rounded-full bg-ocean-50">
                                        <span class="block h-1 rounded-full bg-ocean-500" style="width: {{ max(4, round($count / $hostMax * 100)) }}%"></span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <div class="lg:col-span-12">
                    <div class="flex items-baseline justify-between border-b border-ink pb-2">
                        <h3 class="font-sans text-sm font-semibold text-ink">Disciplines</h3>
                        <a href="{{ route('fields.index') }}" class="text-sm text-ocean-600 hover:text-ocean-700">All {{ count($stats['fields']) }} fields →</a>
                    </div>
                    <div class="grid gap-x-8 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach (Disciplines::byArea() as $area => $list)
                            <div>
                                <p class="pt-4 pb-1 text-xs font-semibold tracking-[0.12em] text-muted uppercase">{{ Disciplines::AREAS[$area] }}</p>
                                <ul>
                                    @foreach ($list as $slug => $label)
                                        <li class="border-b border-line">
                                            <a href="{{ route('discipline.show', $slug) }}" class="group flex items-baseline gap-2 py-2.5 text-sm">
                                                <span @class(['group-hover:underline group-hover:underline-offset-4', 'text-ink group-hover:text-forest-800' => $dCount($slug), 'text-muted' => ! $dCount($slug)])>{{ $label }}</span>
                                                <span class="flex-1 translate-y-[-3px] border-b border-dotted border-line"></span>
                                                <span class="text-muted tabular-nums">{{ $dCount($slug) }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ Recently verified ============ --}}
    <section class="border-b border-line" aria-labelledby="recent-title">
        <div class="container-page py-16 lg:py-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Recently verified</p>
                    <h2 id="recent-title" class="mt-3 text-3xl font-semibold">Latest records</h2>
                </div>
                <a href="{{ route('scholars.index') }}" class="btn-secondary">Browse all {{ $fmt($stats['scholars']) }} researchers</a>
            </div>
            <div class="mt-8">
                @include('catalog::partials.scholar-table', ['scholars' => $recent])
            </div>
        </div>
    </section>

    {{-- ============ Connect: open_to signals ============ --}}
    <section class="border-b border-line bg-mist" aria-labelledby="connect-title">
        <div class="container-page grid gap-10 py-16 lg:grid-cols-12 lg:py-20">
            <div class="lg:col-span-5">
                <p class="eyebrow">Connect</p>
                <h2 id="connect-title" class="mt-3 text-3xl font-semibold">Looking for a mentor, examiner or collaborator?</h2>
                <p class="mt-4 leading-relaxed">
                    Researchers can say what they are open to: supervising students, mentoring, examining theses, speaking, reviewing or collaborating.
                    Only the researchers themselves set these, after signing in with ORCID, and can change or remove them at any time.
                </p>
                <div class="mt-6 flex flex-wrap items-center gap-3">
                    <a href="{{ $connectList }}" class="btn-primary">Browse who is open</a>
                    @if (Route::has('connect.start'))
                        <a href="{{ route('connect.start') }}" class="btn-secondary">I'm a researcher</a>
                    @endif
                </div>
                @if ($hasConnect && ! $connectOpen)
                    <p class="mt-3 text-sm text-muted">Researcher sign-in with ORCID is opening soon.</p>
                @endif
            </div>
            <div class="lg:col-span-7">
                @if (array_sum($stats['open_to']) === 0)
                    <div class="card flex h-full flex-col justify-center p-8">
                        @unless ($connectOpen)<p class="eyebrow">Opening soon</p>@endunless
                        <p @class(['font-serif text-2xl text-ink', 'mt-2' => ! $connectOpen])>Are you a researcher in the directory?</p>
                        <p class="mt-3 text-body">{{ $connectOpen ? 'Tell' : 'Soon you can tell' }} students and colleagues what you are open to. Sign in with ORCID, tick what applies, and it shows on your profile straight away. Switch it off or delete it whenever you like.</p>
                        <ul class="mt-5 flex flex-wrap gap-2">
                            @foreach (OpenTo::cases() as $o)<li class="tag bg-forest-50 text-forest-800 ring-1 ring-forest-100">{{ $o->label() }}</li>@endforeach
                        </ul>
                    </div>
                @else
                <ul class="grid gap-3 sm:grid-cols-2">
                    @foreach (OpenTo::cases() as $o)
                        <li>
                            <a href="{{ $connectLink($o->value) }}" class="card group flex items-center justify-between px-5 py-4 transition-colors hover:border-forest-200">
                                <span class="font-medium text-ink group-hover:text-forest-800">{{ $o->label() }}</span>
                                <span class="flex items-center gap-3 text-sm text-muted tabular-nums">
                                    {{ $stats['open_to'][$o->value] ?? 0 }}
                                    <svg class="size-4 text-forest-600 transition-transform group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 6l6 6-6 6"/></svg>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                @endif
            </div>
        </div>
    </section>

    {{-- ============ How a record is verified ============ --}}
    <section class="border-b border-line" aria-labelledby="method-title">
        <div class="container-page py-16 lg:py-20">
            <div class="grid gap-10 lg:grid-cols-12">
                <div class="lg:col-span-4">
                    <p class="eyebrow">Methodology</p>
                    <h2 id="method-title" class="mt-3 text-3xl font-semibold">Two pieces of evidence, or nothing</h2>
                    <p class="mt-4 leading-relaxed">
                        No record is published without a public source for the person’s current research role and for their tie to an African country.
                        A name is never evidence.
                    </p>
                    <a href="{{ route('about') }}" class="link mt-5 inline-block text-sm font-medium">Read the methodology</a>
                </div>
                <ol class="grid gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-2 lg:col-span-8">
                    @foreach ([
                        ['Lead', 'A person worth checking is found in OpenAlex, a fellowship roster, Wikidata, or a contribution. Leads stay private.'],
                        ['Evidence', 'Official pages are found for the current role and the African tie, with an exact quote from each.'],
                        ['Checks', 'Code confirms every link resolves and contains its quote, the role is outside Africa, and the tie is in Africa.'],
                        ['Human review', 'A maintainer approves each record before it is published, and records are rechecked on a schedule.'],
                    ] as $i => [$step, $text])
                        <li class="bg-white p-6">
                            <span class="font-serif text-sm text-forest-600">0{{ $i + 1 }}</span>
                            <h3 class="mt-2 font-sans text-base font-semibold">{{ $step }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-muted">{{ $text }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- ============ Contribute ============ --}}
    <section class="bg-forest-900 text-white" aria-labelledby="contribute-title">
        <div class="container-page grid gap-10 py-16 lg:grid-cols-12 lg:items-center lg:py-20">
            <div class="lg:col-span-6">
                <h2 id="contribute-title" class="text-3xl font-semibold text-white sm:text-4xl">Know a researcher who belongs here?</h2>
                <p class="mt-4 max-w-xl leading-relaxed text-forest-100">
                    Join yourself, add a colleague, nominate a Scholar of the Month, or correct a profile. Every contribution goes through the same evidence checks and review.
                </p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2 lg:col-span-6">
                @foreach ([
                    ['Join yourself', 'Sign in with LinkedIn or ORCID', route('join.start')],
                    ['Add a colleague', 'With public links', route('contribute.form')],
                    ['Nominate a feature', 'For published scholars', route('contribute').'#nominate'],
                    ['Correct or remove', 'Handled privately', route('privacy').'#correct-or-remove'],
                ] as [$label, $sub, $href])
                    <a href="{{ $href }}" class="group rounded-lg border border-white/15 bg-white/5 p-5 transition-colors hover:border-white/30 hover:bg-white/10">
                        <span class="block font-medium text-white">{{ $label }}</span>
                        <span class="mt-1 block text-sm text-forest-200">{{ $sub }}</span>
                        <span class="mt-4 block text-forest-300 transition-transform group-hover:translate-x-0.5">→</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

</x-catalog::layouts.app>
