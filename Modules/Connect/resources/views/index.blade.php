@php
    use Illuminate\Support\Str;
    use Modules\Scholars\Enums\OpenTo;
    use Modules\Scholars\Support\Countries;
    use Modules\Scholars\Support\Disciplines;

    $active = $filters['open_to'] ?? '';
    $with = fn (array $change) => route('connect.index', array_filter(array_merge($filters, $change), fn ($v) => $v !== null && $v !== ''));
@endphp

<x-catalog::layouts.app title="Connect">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Connect',
        'title' => 'Looking for a mentor, examiner or collaborator?',
        'lede' => 'Researchers who have said what they are open to. Only the researchers set these, after signing in with ORCID, and each entry lapses after 12 months unless they renew it.',
    ])

    <div class="container-page py-10">
        @include('connect::partials.researcher-cta')

        <nav class="mt-8 flex flex-wrap gap-2" aria-label="Open to">
            <a href="{{ $with(['open_to' => null]) }}" @class(['chip', 'border-forest-300 bg-forest-50 text-forest-800' => $active === ''])>Anything <span class="ml-1 text-muted tabular-nums">{{ $total }}</span></a>
            @foreach (OpenTo::cases() as $o)
                <a href="{{ $with(['open_to' => $o->value]) }}" @class(['chip', 'border-forest-300 bg-forest-50 text-forest-800' => $active === $o->value])>{{ $o->label() }} <span class="ml-1 text-muted tabular-nums">{{ $counts[$o->value] }}</span></a>
            @endforeach
        </nav>

        <form method="get" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            @if ($active)<input type="hidden" name="open_to" value="{{ $active }}">@endif
            <div class="lg:col-span-2"><label for="q" class="sr-only">Search</label><input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Name, institution or field" class="input"></div>
            <div>
                <label for="discipline" class="sr-only">Discipline</label>
                <select id="discipline" name="discipline" class="input">
                    <option value="">Any discipline</option>
                    @foreach (Disciplines::all() as $slug => $label)<option value="{{ $slug }}" @selected(($filters['discipline'] ?? '') === $slug)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label for="tie" class="sr-only">African tie</label>
                <select id="tie" name="tie" class="input">
                    <option value="">Any African tie</option>
                    @foreach (Countries::african() as $c => $n)<option value="{{ $c }}" @selected(($filters['tie'] ?? '') === $c)>{{ $n }}</option>@endforeach
                </select>
            </div>
            <button class="btn-primary">Filter</button>
        </form>

        @if ($profiles->isEmpty())
            <div class="mt-10 rounded-lg border border-dashed border-line p-10 text-center">
                <p class="font-serif text-xl text-ink">{{ $total ? 'No one matches these filters yet.' : 'No researchers have joined Connect yet.' }}</p>
                <p class="mt-2 text-body">Are you a researcher in the directory? Be the first to say what you are open to.</p>
                @if (app(\Modules\Connect\Services\OrcidSignIn::class)->configured())
                    <div class="mt-5 flex justify-center">@include('connect::partials.orcid-button')</div>
                @endif
            </div>
        @else
            <ul class="mt-8 grid gap-4 md:grid-cols-2">
                @foreach ($profiles as $p)
                    @php($s = $p->scholar)
                    <li class="card flex gap-4 p-5">
                        <x-catalog::avatar :scholar="$s" />
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('scholars.show', $s) }}" class="font-semibold text-ink hover:text-forest-800 hover:underline">{{ $s->name }}</a>
                            <p class="text-sm text-body">{{ $s->rank }}, {{ $s->organization }} · {{ $s->country_name }}</p>
                            <div class="mt-2 flex flex-wrap gap-1.5">
                                @foreach ($p->signals() as $o)
                                    <span class="tag bg-forest-50 text-forest-800 ring-1 ring-forest-100">{{ $o->label() }}</span>
                                @endforeach
                            </div>
                            @if ($p->note)<p class="mt-3 text-sm text-body">“{{ $p->note }}”</p>@endif
                            <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
                                @if ($p->contact_url)<a href="{{ $p->contact_url }}" class="link" rel="noopener nofollow">How to reach {{ Str::before($s->name, ' ') }} ↗</a>@endif
                                <a href="{{ route('scholars.show', $s) }}" class="text-ocean-600 hover:text-ocean-700">Profile</a>
                                <span class="text-muted">Updated {{ $p->renewed_at->format('M Y') }}</span>
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-8">{{ $profiles->links() }}</div>
        @endif

    </div>
</x-catalog::layouts.app>
