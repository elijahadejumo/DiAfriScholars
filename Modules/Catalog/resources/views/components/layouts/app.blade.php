@props([
    'title' => null,
    'description' => 'The open, evidence-backed directory of African researchers and scientists working outside Africa, at every career stage.',
])

@php
    $nav = [
        ['Directory', route('scholars.index'), 'scholars.*'],
        ['Fields', route('fields.index'), 'field*'],
        ['Countries', route('countries.index'), 'countr*'],
        ['Featured', route('featured.index'), 'featured.*'],
        ...(Route::has('connect.index') ? [['Connect', route('connect.index'), 'connect.*']] : []),
        ['About', route('about'), 'about'],
    ];
@endphp

<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}DiAfriScholars</title>
    <meta name="description" content="{{ $description }}">
    <meta property="og:title" content="{{ $title ?? 'DiAfriScholars' }}">
    <meta property="og:description" content="{{ $description }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-50 focus:rounded focus:bg-white focus:px-4 focus:py-2 focus:shadow">Skip to content</a>

    @if (config('catalog.sample_data'))
        <div class="border-b border-ocean-100 bg-ocean-50 text-ocean-700">
            <p class="container-page py-2 text-center text-xs sm:text-sm">
                <strong class="font-semibold">Preview.</strong>
                Every person, institution and link shown is fictional sample data. No real records are published yet.
            </p>
        </div>
    @endif

    <header class="sticky top-0 z-40 border-b border-line bg-white/95 backdrop-blur supports-[backdrop-filter]:bg-white/85">
        <div class="container-page flex h-16 items-center gap-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5" aria-label="DiAfriScholars home">
                @include('catalog::partials.logo-mark', ['class' => 'size-8'])
                <span class="font-serif text-[1.3rem] font-semibold tracking-tight text-ink">DiAfri<span class="text-forest-700">Scholars</span></span>
            </a>

            <nav class="hidden flex-1 lg:block" aria-label="Main">
                <ul class="flex items-center gap-1">
                    @foreach ($nav as [$label, $href, $pattern])
                        <li>
                            <a href="{{ $href }}"
                               @class([
                                   'rounded-md px-3 py-2 text-sm font-medium transition-colors',
                                   'text-forest-800 bg-forest-50' => request()->routeIs($pattern),
                                   'text-body hover:text-ink hover:bg-mist' => ! request()->routeIs($pattern),
                               ])
                               @if (request()->routeIs($pattern)) aria-current="page" @endif>{{ $label }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>

            <div class="ml-auto hidden items-center gap-3 lg:flex">
                <a href="{{ route('data.index') }}" class="text-sm font-medium text-body hover:text-ink">Open data</a>
                <a href="{{ route('contribute.form') }}" class="text-sm font-medium text-body hover:text-ink">Add a scholar</a>
                <a href="{{ route('join.start') }}" class="btn-primary">Join the directory</a>
            </div>

            <details class="group ml-auto lg:hidden">
                <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-md border border-line text-ink [&::-webkit-details-marker]:hidden" aria-label="Menu">
                    <svg class="size-5 group-open:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                    <svg class="hidden size-5 group-open:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                </summary>
                <nav class="absolute inset-x-0 top-16 border-b border-line bg-white shadow-sm" aria-label="Mobile">
                    <ul class="container-page space-y-1 py-4">
                        @foreach ($nav as [$label, $href])
                            <li><a href="{{ $href }}" class="block rounded-md px-3 py-2.5 font-medium text-ink hover:bg-mist">{{ $label }}</a></li>
                        @endforeach
                        <li><a href="{{ route('data.index') }}" class="block rounded-md px-3 py-2.5 font-medium text-ink hover:bg-mist">Open data</a></li>
                        <li><a href="{{ route('contribute.form') }}" class="block rounded-md px-3 py-2.5 font-medium text-ink hover:bg-mist">Add a scholar</a></li>
                        <li class="pt-2"><a href="{{ route('join.start') }}" class="btn-primary w-full">Join the directory</a></li>
                    </ul>
                </nav>
            </details>
        </div>
    </header>

    <main id="main" class="flex-1">
        {{ $slot }}
    </main>

    <footer class="border-t border-line bg-white">
        <div class="container-page grid gap-10 py-14 md:grid-cols-12">
            <div class="md:col-span-4">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                    @include('catalog::partials.logo-mark', ['class' => 'size-7'])
                    <span class="font-serif text-lg font-semibold text-ink">DiAfri<span class="text-forest-700">Scholars</span></span>
                </a>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-muted">
                    The open, always-current directory of African researchers and scientists abroad, at every career stage. Every entry cites the public evidence behind it.
                </p>
            </div>

            @foreach ([
                'Directory' => [['Browse scholars', route('scholars.index')], ['Fields', route('fields.index')], ['Countries', route('countries.index')], ['Scholar of the Month', route('featured.index')]],
                'Project' => [['About & methodology', route('about')], ['Contribute', route('contribute')], ['Privacy', route('privacy')], ['Source code', config('catalog.repository_url')]],
                'Open data' => [['Download JSON', route('data.json')], ['Download CSV', route('data.csv')], ['Data licence (CC BY 4.0)', route('data.index')]],
            ] as $heading => $links)
                <div class="md:col-span-2 {{ $loop->first ? 'md:col-start-7' : '' }}">
                    <h2 class="font-sans text-xs font-semibold tracking-[0.14em] text-ink uppercase">{{ $heading }}</h2>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        @foreach ($links as [$label, $href])
                            <li><a href="{{ $href }}" class="text-muted hover:text-forest-700">{{ $label }}</a></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>

        <div class="border-t border-line">
            <div class="container-page flex flex-col gap-3 py-6 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
                <p>Code MIT · Data CC BY 4.0, attributed to “DiAfriScholars contributors” · Includes data from OpenAlex and Wikidata (CC0).</p>
                <p>No tracking cookies or analytics. <a href="{{ route('privacy') }}#correct-or-remove" class="underline underline-offset-2 hover:text-forest-700">Correct or remove a profile</a></p>
            </div>
        </div>
    </footer>
</body>
</html>
