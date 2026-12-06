<x-catalog::layouts.app title="Scholar of the Month">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Featured',
        'title' => 'Scholar of the Month',
        'lede' => 'Each month we feature one researcher from the directory, in their own words. Living scholars approve every feature before it appears.',
    ])

    <div class="container-page py-12">
        @if ($current)
            <a href="{{ route('featured.show', $current->month) }}" class="card group grid overflow-hidden transition-colors hover:border-forest-200 lg:grid-cols-12">
                <div class="p-8 lg:col-span-8 lg:p-10">
                    <p class="eyebrow">{{ $current->month_label }} · Current</p>
                    <h2 class="mt-4 text-3xl leading-tight font-semibold group-hover:text-forest-800 sm:text-4xl">{{ $current->headline }}</h2>
                    <p class="mt-4 max-w-2xl text-lg leading-relaxed">{{ $current->summary }}</p>
                    <span class="mt-6 inline-block text-sm font-medium text-ocean-600">Read the feature →</span>
                </div>
                <div class="flex items-center gap-4 border-t border-line bg-mist p-8 lg:col-span-4 lg:border-t-0 lg:border-l">
                    <x-catalog::avatar :scholar="$current->scholar" size="lg" />
                    <div>
                        <p class="font-serif text-xl font-semibold text-ink">{{ $current->scholar->name }}</p>
                        <p class="text-sm text-muted">{{ $current->scholar->rank }}</p>
                        <p class="text-sm text-muted">{{ $current->scholar->organization }}</p>
                    </div>
                </div>
            </a>
        @else
            <p class="text-muted">The first Scholar of the Month will appear here soon.</p>
        @endif

        @if ($archive->isNotEmpty())
            <h2 class="mt-14 border-b border-ink pb-2 font-sans text-sm font-semibold">Archive</h2>
            <ol class="divide-y divide-line">
                @foreach ($archive as $f)
                    <li>
                        <a href="{{ route('featured.show', $f->month) }}" class="group grid gap-2 py-6 sm:grid-cols-12 sm:gap-6">
                            <span class="text-sm text-muted tabular-nums sm:col-span-2">{{ $f->month_label }}</span>
                            <span class="sm:col-span-7">
                                <span class="block font-serif text-xl font-semibold text-ink group-hover:text-forest-800">{{ $f->headline }}</span>
                                <span class="mt-1 block text-sm text-muted">{{ \Illuminate\Support\Str::limit($f->summary, 160) }}</span>
                            </span>
                            <span class="text-sm sm:col-span-3 sm:text-right">
                                <span class="block font-medium text-ink">{{ $f->scholar->name }}</span>
                                <span class="block text-muted">{{ $f->scholar->organization }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        @endif

        <p class="mt-12 text-sm text-muted">
            Know someone in the directory whose work deserves a wider audience?
            <a href="{{ route('contribute') }}#nominate" class="link">Nominate a Scholar of the Month</a>.
        </p>
    </div>
</x-catalog::layouts.app>
