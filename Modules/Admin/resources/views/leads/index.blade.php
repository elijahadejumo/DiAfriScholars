@php
    use Modules\Scholars\Support\Countries;
    use Modules\Scholars\Support\Disciplines;
@endphp

<x-admin::layout title="Review queue">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">Review queue</h1>
            <p class="mt-1 text-sm text-muted">Private. Form submissions first, then discovered leads by score. Nothing here is public until approved.</p>
        </div>
    </div>

    <form class="mt-6 flex flex-wrap items-end gap-3 text-sm" method="get">
        <div><label class="field-label" for="q">Search</label><input id="q" name="q" value="{{ request('q') }}" class="input w-56" placeholder="Name or institution"></div>
        <div>
            <label class="field-label" for="status">Status</label>
            <select id="status" name="status" class="input">
                @foreach (['open' => 'Open (new + deferred)', 'new' => 'New', 'deferred' => 'Deferred', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $v => $l)
                    <option value="{{ $v }}" @selected($status === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="field-label" for="source">Source</label>
            <select id="source" name="source" class="input">
                <option value="">Any</option>
                @foreach (['submission' => 'Form submissions', 'orcid' => 'ORCID alumni', 'openalex' => 'OpenAlex', 'committee' => 'Conference committees', 'csv' => 'CSV upload'] as $v => $l)
                    <option value="{{ $v }}" @selected(request('source') === $v)>{{ $l }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="field-label" for="tie">African country</label>
            <select id="tie" name="tie" class="input">
                <option value="">Any</option>
                @foreach (Countries::african() as $c => $n)<option value="{{ $c }}" @selected(request('tie') === $c)>{{ $n }}</option>@endforeach
            </select>
        </div>
        <div>
            <label class="field-label" for="discipline">Discipline</label>
            <select id="discipline" name="discipline" class="input">
                <option value="">Any</option>
                <option value="social" @selected(request('discipline') === 'social')>Any social science, humanities or business</option>
                @foreach (Disciplines::byArea() as $area => $list)
                    <optgroup label="{{ Disciplines::AREAS[$area] }}">
                        @foreach ($list as $slug => $label)<option value="{{ $slug }}" @selected(request('discipline') === $slug)>{{ $label }}</option>@endforeach
                    </optgroup>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 pb-2.5 text-body"><input type="checkbox" name="photo" value="1" class="accent-forest-700" @checked(request()->boolean('photo'))> Has a photo</label>
        <label class="flex items-center gap-2 pb-2.5 text-body"><input type="checkbox" name="studied" value="1" class="accent-forest-700" @checked(request()->boolean('studied'))> Studied in Africa (ORCID)</label>
        <button class="btn-secondary">Filter</button>
    </form>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[760px] text-left text-sm">
            <thead class="border-b border-line bg-mist text-xs font-semibold tracking-wide text-muted uppercase">
                <tr><th class="px-4 py-3">Score</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Works at</th><th class="px-4 py-3">African tie</th><th class="px-4 py-3">Source</th><th class="px-4 py-3">Status</th></tr>
            </thead>
            <tbody class="divide-y divide-line bg-white">
                @forelse ($leads as $lead)
                    <tr class="hover:bg-forest-50/40">
                        <td class="px-4 py-3">@include('admin::partials.score', ['score' => $lead->score])</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.leads.show', $lead) }}" class="font-medium text-ink hover:text-forest-800 hover:underline">{{ $lead->name }}</a>
                            @if ($lead->kind !== 'add')<span class="tag ml-1 bg-ocean-50 text-ocean-700">{{ $lead->kind }}</span>@endif
                            @if ($lead->photo_url)<span class="tag ml-1 bg-forest-50 text-forest-800 ring-1 ring-forest-100">photo</span>@endif
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $lead->current['organization'] ?? '—' }}@isset($lead->current['country']) · {{ $lead->current['country'] }}@endisset</td>
                        <td class="px-4 py-3">
                            @php($edu = $lead->africanEducation())
                            @if ($edu)
                                <span class="text-forest-800">Degree: {{ \Illuminate\Support\Str::limit($edu[0]['organization'], 34) }}</span>
                            @else
                                <span class="text-muted">{{ collect($lead->african_ties)->pluck('country')->filter()->unique()->map(fn ($c) => Countries::name($c))->implode(', ') ?: '—' }}</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-muted">{{ ['submission' => 'Form', 'orcid' => 'ORCID alumni', 'openalex' => 'OpenAlex', 'committee' => 'Committee', 'csv' => 'CSV'][$lead->source] ?? $lead->source }}</td>
                        <td class="px-4 py-3 text-muted">{{ ucfirst($lead->status) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-muted">Nothing here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $leads->links() }}</div>
</x-admin::layout>
