@php($s = $feature->scholar)

<x-catalog::layouts.app :title="$feature->headline" :description="$feature->summary">
    <article>
        <header class="border-b border-line bg-mist">
            <div class="container-page max-w-4xl py-12 lg:py-16">
                <nav class="text-sm text-muted" aria-label="Breadcrumb">
                    <a href="{{ route('home') }}" class="hover:text-forest-700">Home</a>
                    <span class="mx-1.5">/</span>
                    <a href="{{ route('featured.index') }}" class="hover:text-forest-700">Scholar of the Month</a>
                    <span class="mx-1.5">/</span>
                    <span class="text-ink">{{ $feature->month_label }}</span>
                </nav>
                <p class="eyebrow mt-8">Scholar of the Month · {{ $feature->month_label }}@if ($feature->theme) · {{ $feature->theme }}@endif</p>
                <h1 class="mt-4 text-4xl leading-tight font-semibold sm:text-5xl">{{ $feature->headline }}</h1>
                <p class="mt-6 text-xl leading-relaxed text-body">{{ $feature->summary }}</p>
                <a href="{{ route('scholars.show', $s) }}" class="mt-8 flex items-center gap-4">
                    <x-catalog::avatar :scholar="$s" size="md" />
                    <span>
                        <span class="block font-semibold text-ink hover:text-forest-800">{{ $s->name }}</span>
                        <span class="block text-sm text-muted">{{ $s->rank }}, {{ $s->organization }} · {{ $s->country_name }}</span>
                    </span>
                </a>
            </div>
        </header>

        <div class="container-page max-w-4xl py-12">
            @if ($feature->qa)
                <h2 class="sr-only">Questions and answers</h2>
                <dl class="space-y-10">
                    @foreach ($feature->qa as $item)
                        <div>
                            <dt class="font-sans text-base font-semibold text-ink">{{ $item['q'] }}</dt>
                            <dd class="mt-3 border-l-2 border-forest-500 pl-6 font-serif text-xl leading-relaxed text-ink">{{ $item['a'] }}</dd>
                        </div>
                    @endforeach
                </dl>
            @endif

            @if ($feature->sources)
                <section class="mt-12" aria-labelledby="feature-sources">
                    <h2 id="feature-sources" class="font-sans text-sm font-semibold">Sources</h2>
                    <ul class="mt-3 space-y-2 text-sm">
                        @foreach ($feature->sources as $src)
                            <li><a href="{{ $src['url'] }}" class="link" rel="noopener">{{ $src['title'] }}</a></li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <footer class="mt-14 flex flex-wrap items-center justify-between gap-4 border-t border-line pt-6 text-sm text-muted">
                <p>
                    @if ($feature->approved_at)
                        Approved by {{ \Illuminate\Support\Str::before($s->name, ' ') }} on {{ $feature->approved_at->format('j F Y') }}.
                    @else
                        A legacy feature, written from the published sources above.
                    @endif
                </p>
                <div class="flex gap-3">
                    <a href="{{ route('scholars.show', $s) }}" class="btn-secondary">View profile</a>
                    <a href="{{ route('featured.index') }}" class="btn-secondary">All features</a>
                </div>
            </footer>
        </div>
    </article>
</x-catalog::layouts.app>
