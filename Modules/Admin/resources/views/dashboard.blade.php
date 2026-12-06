<x-admin::layout title="Dashboard">
    <h1 class="text-3xl font-semibold">Dashboard</h1>

    <dl class="mt-6 grid grid-cols-2 gap-px overflow-hidden rounded-lg border border-line bg-line sm:grid-cols-4">
        @foreach ([
            ['Published', $counts['published'], route('admin.scholars.index')],
            ['Waiting for review', $counts['open'], route('admin.leads.index')],
            ['New submissions', $counts['submissions'], route('admin.leads.index', ['source' => 'submission'])],
            ['Strong leads (score 50+)', $counts['strong'], route('admin.leads.index')],
        ] as [$label, $n, $href])
            <a href="{{ $href }}" class="bg-white p-5 hover:bg-forest-50/50">
                <dt class="text-xs text-muted">{{ $label }}</dt>
                <dd class="mt-1 font-serif text-3xl font-semibold text-ink tabular-nums">{{ number_format($n) }}</dd>
            </a>
        @endforeach
    </dl>

    <div class="mt-8 grid gap-6 xl:grid-cols-2">
        <section class="card">
            <div class="flex items-center justify-between border-b border-line px-5 py-3">
                <h2 class="font-sans text-sm font-semibold">New submissions from the form</h2>
                <a href="{{ route('admin.leads.index', ['source' => 'submission']) }}" class="text-sm text-ocean-600">All →</a>
            </div>
            @forelse ($recentSubmissions as $lead)
                <a href="{{ route('admin.leads.show', $lead) }}" class="flex items-center justify-between gap-4 border-b border-line px-5 py-3 text-sm last:border-0 hover:bg-mist">
                    <span><span class="font-medium text-ink">{{ $lead->name }}</span> <span class="text-muted">· {{ ucfirst($lead->kind) }}{{ $lead->is_self ? ' · self-submitted' : '' }}</span></span>
                    <span class="text-xs text-muted">{{ $lead->created_at->diffForHumans() }}</span>
                </a>
            @empty
                <p class="px-5 py-6 text-sm text-muted">No new submissions.</p>
            @endforelse
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-line px-5 py-3">
                <h2 class="font-sans text-sm font-semibold">Strongest discovered leads</h2>
                <a href="{{ route('admin.leads.index') }}" class="text-sm text-ocean-600">Queue →</a>
            </div>
            @forelse ($topLeads as $lead)
                <a href="{{ route('admin.leads.show', $lead) }}" class="flex items-center justify-between gap-4 border-b border-line px-5 py-3 text-sm last:border-0 hover:bg-mist">
                    <span><span class="font-medium text-ink">{{ $lead->name }}</span> <span class="text-muted">· {{ $lead->current['organization'] ?? '' }}</span></span>
                    @include('admin::partials.score', ['score' => $lead->score])
                </a>
            @empty
                <p class="px-5 py-6 text-sm text-muted">No leads yet. <a href="{{ route('admin.import.index') }}" class="link">Run a discovery</a>.</p>
            @endforelse
        </section>
    </div>

    <p class="mt-8 text-sm text-muted">
        Open leads by source: @foreach ($bySource as $source => $n){{ $source }} {{ $n }}@if (! $loop->last), @endif @endforeach ·
        Approved {{ $counts['approved'] }} · Rejected {{ $counts['rejected'] }} · Suppressed {{ $counts['suppressed'] }}
    </p>
</x-admin::layout>
