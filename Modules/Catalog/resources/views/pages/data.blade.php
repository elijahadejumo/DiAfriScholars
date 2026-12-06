<x-catalog::layouts.app title="Open data">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Open data',
        'title' => 'Download the dataset',
        'lede' => 'The full directory is free to download and reuse under CC BY 4.0, attributed to “DiAfriScholars contributors”.',
    ])

    <div class="container-page py-12">
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ([
                ['JSON', 'Complete records, including every evidence entry with its URL, quote and retrieval date.', route('data.json'), 'scholars.json'],
                ['CSV', 'One row per researcher, for spreadsheets. Multi-value fields are separated by semicolons.', route('data.csv'), 'scholars.csv'],
            ] as [$fmt, $text, $href, $file])
                <a href="{{ $href }}" class="card group flex items-start gap-5 p-7 transition-colors hover:border-forest-200">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-md bg-forest-50 font-mono text-xs font-semibold text-forest-800 ring-1 ring-forest-100">{{ $fmt }}</span>
                    <span>
                        <span class="block font-serif text-xl font-semibold text-ink group-hover:text-forest-800">{{ $file }}</span>
                        <span class="mt-1 block text-sm leading-relaxed text-muted">{{ $text }}</span>
                        <span class="mt-3 block text-sm font-medium text-ocean-600">{{ number_format($stats['scholars']) }} records · Download →</span>
                    </span>
                </a>
            @endforeach
        </div>
        <p class="mt-8 max-w-3xl text-sm text-muted">The dataset contains only what is already public on profile pages. Publication lists are not copied; follow the ORCID and OpenAlex links instead.</p>
    </div>
</x-catalog::layouts.app>
