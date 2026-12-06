@php
    use Illuminate\Support\Str;
    use Modules\Scholars\Support\Disciplines;

    $groups = collect($stats['fields'])->sortKeys()->groupBy(fn ($n, $f) => Str::upper(Str::substr($f, 0, 1)), preserveKeys: true);

    // Fields under each discipline, most common first.
    $fieldsBy = [];
    foreach ($stats['fields'] as $field => $n) {
        foreach (Disciplines::forField($field) as $d) {
            $fieldsBy[$d][$field] = $n;
        }
    }
@endphp

<x-catalog::layouts.app title="Disciplines and fields">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Fields',
        'title' => 'Browse by discipline',
        'lede' => 'The catalog covers every discipline, from economics and law to physics and medicine. Fine-grained fields come from OpenAlex topics, at most five per researcher.',
    ])

    <div class="container-page py-12">
        <div class="grid gap-12 lg:grid-cols-3">
            @foreach (Disciplines::byArea() as $area => $list)
                <section aria-labelledby="area-{{ $area }}">
                    <h2 id="area-{{ $area }}" class="border-b border-ink pb-2 font-sans text-sm font-semibold text-ink">{{ Disciplines::AREAS[$area] }}</h2>
                    <ul>
                        @foreach ($list as $slug => $label)
                            @php($n = $stats['disciplines'][$slug] ?? 0)
                            <li class="border-b border-line py-3">
                                <a href="{{ route('discipline.show', $slug) }}" class="group flex items-baseline gap-2 text-sm">
                                    <span @class(['font-medium group-hover:underline group-hover:underline-offset-4', 'text-ink group-hover:text-forest-800' => $n, 'text-muted' => ! $n])>{{ $label }}</span>
                                    <span class="flex-1 translate-y-[-3px] border-b border-dotted border-line"></span>
                                    <span class="text-muted tabular-nums">{{ $n }}</span>
                                </a>
                                @if (! empty($fieldsBy[$slug]))
                                    <p class="mt-1.5 text-xs leading-relaxed text-muted">
                                        @foreach (array_slice($fieldsBy[$slug], 0, 6, true) as $field => $c)
                                            <a href="{{ route('field.show', Str::slug($field)) }}" class="hover:text-forest-700 hover:underline">{{ $field }}</a>@if (! $loop->last), @endif
                                        @endforeach
                                        @if (count($fieldsBy[$slug]) > 6)<span> and {{ count($fieldsBy[$slug]) - 6 }} more</span>@endif
                                    </p>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>

        <p class="mt-8 text-sm text-muted">
            Know a researcher in a discipline with few entries?
            <a href="{{ route('contribute') }}" class="text-ocean-600 hover:text-ocean-700">Suggest them</a>.
        </p>

        @if ($groups->isNotEmpty())
            <h2 class="mt-16 border-b border-ink pb-2 font-sans text-sm font-semibold text-ink">All fields, A–Z</h2>
            <nav class="mt-4 flex flex-wrap gap-1 border-b border-line pb-4" aria-label="Jump to letter">
                @foreach ($groups->keys() as $letter)
                    <a href="#letter-{{ $letter }}" class="flex size-8 items-center justify-center rounded text-sm font-medium text-forest-700 hover:bg-forest-50">{{ $letter }}</a>
                @endforeach
            </nav>
            <div class="mt-8 columns-1 gap-10 sm:columns-2 lg:columns-3">
                @foreach ($groups as $letter => $fields)
                    <section id="letter-{{ $letter }}" class="mb-8 break-inside-avoid scroll-mt-24">
                        <h3 class="font-serif text-2xl font-semibold text-forest-700">{{ $letter }}</h3>
                        <ul class="mt-2">
                            @foreach ($fields as $field => $n)
                                <li class="border-b border-line">
                                    <a href="{{ route('field.show', Str::slug($field)) }}" class="group flex items-baseline gap-2 py-2 text-sm">
                                        <span class="text-ink group-hover:text-forest-800 group-hover:underline group-hover:underline-offset-4">{{ $field }}</span>
                                        <span class="flex-1 translate-y-[-3px] border-b border-dotted border-line"></span>
                                        <span class="text-muted tabular-nums">{{ $n }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-catalog::layouts.app>
