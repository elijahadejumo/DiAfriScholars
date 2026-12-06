@php
    use Modules\Scholars\Support\Countries;

    $byName = fn (array $counts) => collect($counts)->sortKeysUsing(fn ($a, $b) => strcmp(Countries::name($a), Countries::name($b)));
@endphp

<x-catalog::layouts.app title="Countries">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Countries',
        'title' => 'Browse by country',
        'lede' => 'By the African country a researcher has a documented tie to, and by the country where they work today.',
    ])

    <div class="container-page grid gap-14 py-12 lg:grid-cols-2">
        <section aria-labelledby="tie">
            <h2 id="tie" class="border-b border-ink pb-2 font-sans text-sm font-semibold">African tie</h2>
            <ul class="grid sm:grid-cols-2 sm:gap-x-8">
                @foreach ($byName($stats['tie_countries']) as $code => $n)
                    <li class="border-b border-line">
                        <a href="{{ route('country.show', strtolower($code)) }}" class="group flex items-baseline gap-2 py-2.5 text-sm">
                            <span class="text-ink group-hover:text-forest-800 group-hover:underline group-hover:underline-offset-4">{{ Countries::name($code) }}</span>
                            <span class="flex-1 translate-y-[-3px] border-b border-dotted border-line"></span>
                            <span class="text-muted tabular-nums">{{ $n }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
            <p class="mt-4 text-sm text-muted">The directory covers all 54 African countries. Launch focus is researchers with a Nigerian tie.</p>
        </section>

        <section id="host" aria-labelledby="host-title" class="scroll-mt-24">
            <h2 id="host-title" class="border-b border-ink pb-2 font-sans text-sm font-semibold">Where they work</h2>
            <ul class="grid sm:grid-cols-2 sm:gap-x-8">
                @foreach ($byName($stats['host_countries']) as $code => $n)
                    <li class="border-b border-line">
                        <a href="{{ route('scholars.index', ['country' => $code]) }}" class="group flex items-baseline gap-2 py-2.5 text-sm">
                            <span class="text-ink group-hover:text-ocean-700 group-hover:underline group-hover:underline-offset-4">{{ Countries::name($code) }}</span>
                            <span class="flex-1 translate-y-[-3px] border-b border-dotted border-line"></span>
                            <span class="text-muted tabular-nums">{{ $n }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
</x-catalog::layouts.app>
