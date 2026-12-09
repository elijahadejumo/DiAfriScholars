@php
    use Illuminate\Support\Str;
    use Modules\Scholars\Support\Countries;

    $sourceLabel = ['submission' => 'Form submission', 'orcid' => 'ORCID alumni discovery', 'openalex' => 'OpenAlex discovery', 'committee' => 'Conference committee', 'csv' => 'CSV upload'][$lead->source] ?? $lead->source;
    $joinedWith = $lead->raw['joined_with'] ?? null;
    if ($joinedWith) {
        $sourceLabel = 'Joined with '.($joinedWith === 'linkedin' ? 'LinkedIn' : 'ORCID');
    }
    $search = 'https://duckduckgo.com/?q='.rawurlencode('"'.$lead->name.'" '.($lead->current['organization'] ?? ''));
    $isOpen = in_array($lead->status, ['new', 'deferred'], true);
@endphp

<x-admin::layout :title="'Review: '.$lead->name">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <a href="{{ route('admin.leads.index') }}" class="text-sm text-muted hover:text-forest-700">← Review queue</a>
            <h1 class="mt-2 text-3xl font-semibold">{{ $lead->name }}</h1>
            <p class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted">
                @include('admin::partials.score', ['score' => $lead->score])
                <span>{{ $sourceLabel }}</span>
                @if ($lead->kind !== 'add')<span class="tag bg-ocean-50 text-ocean-700">{{ ucfirst($lead->kind) }} request</span>@endif
                @if ($lead->is_self)<span class="tag bg-forest-50 text-forest-800">Submitted by the person</span>@endif
                @if ($lead->raw['orcid_signed_in'] ?? false)<span class="tag bg-forest-50 text-forest-800 ring-1 ring-forest-200">✓ Signed in with ORCID {{ $lead->orcid }}</span>@endif
                @if ($joinedWith === 'linkedin')<span class="tag bg-forest-50 text-forest-800 ring-1 ring-forest-200">✓ Signed in with LinkedIn{{ ($lead->raw['email_domain'] ?? null) ? ' · verified email at '.$lead->raw['email_domain'] : '' }}</span>@endif
                <span>· {{ ucfirst($lead->status) }}</span>
                @if ($lead->reviewed_by)<span>· by {{ $lead->reviewed_by }} {{ $lead->reviewed_at?->diffForHumans() }}</span>@endif
            </p>
        </div>
        @if ($next)
            <a href="{{ route('admin.leads.show', $next) }}" class="btn-secondary">Skip to next →</a>
        @endif
    </div>

    @if ($lead->kind === 'remove' && $lead->scholar)
        <div class="mt-6 rounded-md border border-red-200 bg-red-50 p-5 text-sm text-red-900">
            <p class="font-semibold">Removal request for <a href="{{ route('scholars.show', $lead->scholar) }}" class="underline" target="_blank">{{ $lead->scholar->name }}</a></p>
            <p class="mt-2 whitespace-pre-line">{{ $lead->notes }}</p>
            @if ($isOpen)
                <form method="post" action="{{ route('admin.leads.remove', $lead) }}" class="mt-4" onsubmit="return confirm('Delete this profile and suppress the person permanently?')">
                    @csrf
                    <button class="btn bg-red-700 text-white hover:bg-red-800">Remove profile and suppress</button>
                </form>
            @endif
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-12">
        {{-- The draft record --}}
        <div class="xl:col-span-7">
            @if ($lead->kind !== 'remove')
                <form method="post" action="{{ route('admin.leads.approve', $lead) }}" id="approve-form">
                    @csrf
                    @include('admin::partials.record-form', ['record' => $record, 'uploadUrl' => $lead->photo_upload ? route('admin.leads.upload', $lead) : null, 'staffSearch' => $staffSearch])
                    @if ($isOpen)
                        <div class="sticky bottom-0 mt-6 flex flex-wrap items-center gap-3 border-t border-line bg-mist/95 py-4 backdrop-blur">
                            <button class="btn-primary px-6">{{ $lead->kind === 'update' ? 'Approve and update profile' : 'Approve and publish' }}</button>
                            <p class="text-xs text-muted">Publishing makes this record, and the sources above, public.</p>
                        </div>
                    @endif
                </form>
            @endif
        </div>

        {{-- What the pipeline found --}}
        <aside class="space-y-5 xl:col-span-5">
            @if ($isOpen)
                <section class="card p-5">
                    <h2 class="font-sans text-sm font-semibold">Decision</h2>
                    <form method="post" action="{{ route('admin.leads.reject', $lead) }}" class="mt-3 space-y-2">
                        @csrf
                        <label for="reason" class="sr-only">Reason for rejecting</label>
                        <select id="reason" name="reason" class="input">
                            <option value="No evidence of a tie to an African country">No evidence of an African tie</option>
                            <option value="Visiting researcher or collaborator, not a diaspora scholar">Visiting researcher or collaborator</option>
                            <option value="Current role is in Africa">Current role is in Africa</option>
                            <option value="Not a research role">Not a research role</option>
                            <option value="Cannot confirm identity (name ambiguous)">Cannot confirm identity</option>
                            <option value="Duplicate of an existing profile">Duplicate</option>
                            <option value="Spam or not a real submission">Spam</option>
                        </select>
                        <div class="flex gap-2">
                            <button class="btn-secondary flex-1">Reject</button>
                            <button form="defer-form" class="btn-secondary flex-1">Defer</button>
                        </div>
                    </form>
                    <form id="defer-form" method="post" action="{{ route('admin.leads.defer', $lead) }}">@csrf<input type="hidden" name="reason" value="Needs more evidence"></form>
                    <form method="post" action="{{ route('admin.leads.recheck', $lead) }}" class="mt-2">@csrf<button class="w-full text-left text-xs text-ocean-600 hover:text-ocean-700">Re-check ORCID and submitted links</button></form>
                </section>
            @elseif ($lead->review_note)
                <p class="card p-4 text-sm text-muted">Note: {{ $lead->review_note }}</p>
            @endif

            <section class="card p-5 text-sm">
                <h2 class="font-sans text-sm font-semibold">Look them up</h2>
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($lead->orcid)<a class="chip" href="https://orcid.org/{{ $lead->orcid }}" target="_blank" rel="noopener">ORCID</a>@endif
                    @if ($lead->openalex)<a class="chip" href="https://openalex.org/authors/{{ $lead->openalex }}" target="_blank" rel="noopener">OpenAlex</a>@endif
                    <a class="chip" href="{{ $search }}" target="_blank" rel="noopener">Web search</a>
                    @if ($lead->scholar)<a class="chip" href="{{ route('scholars.show', $lead->scholar) }}" target="_blank">Current profile</a>@endif
                </div>
                @if ($lead->works_count)<p class="mt-3 text-muted">{{ number_format($lead->works_count) }} works in OpenAlex.</p>@endif
            </section>

            @if ($lead->source === 'committee' && $lead->notes)
                <section class="card p-5 text-sm">
                    <h2 class="font-sans text-sm font-semibold">Conference committee</h2>
                    <p class="mt-2 whitespace-pre-line text-body">{{ $lead->notes }}</p>
                    <p class="mt-2 text-xs text-muted">A committee seat is not evidence of an African tie. Check the education and affiliations below.</p>
                </section>
            @endif

            @if ($lead->source === 'submission' || $lead->source === 'csv')
                <section class="card p-5 text-sm">
                    <h2 class="font-sans text-sm font-semibold">Submitted</h2>
                    <dl class="mt-3 space-y-2">
                        @foreach (['role_url' => 'Role link', 'tie_url' => 'Tie link'] as $k => $label)
                            @if ($lead->$k)
                                <div>
                                    <dt class="text-muted">{{ $label }}</dt>
                                    <dd><a href="{{ $lead->$k }}" class="link break-all" target="_blank" rel="noopener nofollow">{{ $lead->$k }}</a></dd>
                                    @php($c = $lead->checks[$k === 'role_url' ? 'role' : 'tie'] ?? null)
                                    @if ($c)
                                        <dd class="mt-1 text-xs">
                                            @if ($c['error'])
                                                <span class="text-red-700">Could not check: {{ $c['error'] }}</span>
                                            @else
                                                <span @class(['text-forest-700' => $c['name_found'], 'text-red-700' => ! $c['name_found']])>{{ $c['name_found'] ? '✓ Name found on the page' : '✗ Name not found on the page' }}</span>
                                                <span class="text-muted">· HTTP {{ $c['status'] }}{{ $c['title'] ? ' · '.$c['title'] : '' }}</span>
                                            @endif
                                        </dd>
                                    @elseif ($lead->status === 'new')
                                        <dd class="mt-1 text-xs text-muted">Check pending…</dd>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                        @if ($lead->tie_country)<div><dt class="text-muted">Tie</dt><dd>{{ Countries::name($lead->tie_country) }} · {{ $lead->tie_basis }}</dd></div>@endif
                        @if ($lead->notes)<div><dt class="text-muted">Notes</dt><dd class="whitespace-pre-line">{{ $lead->notes }}</dd></div>@endif
                    </dl>
                </section>
            @endif

            @if ($lead->education)
                <section class="card p-5 text-sm">
                    <h2 class="font-sans text-sm font-semibold">Education (ORCID)</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach ($lead->education as $e)
                            <li @class(['rounded bg-forest-50 px-2 py-1 ring-1 ring-forest-100' => Countries::isAfrican($e['country'])])>
                                <span class="font-medium text-ink">{{ $e['role'] ?: 'Degree' }}</span>, {{ $e['organization'] }} · {{ Countries::name($e['country']) }}
                                <span class="text-muted">{{ $e['start'] }}{{ $e['end'] ? '–'.$e['end'] : '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($lead->employment)
                <section class="card p-5 text-sm">
                    <h2 class="font-sans text-sm font-semibold">Employment (ORCID)</h2>
                    <ul class="mt-3 space-y-2">
                        @foreach (array_slice($lead->employment, 0, 8) as $e)
                            <li>
                                <span class="font-medium text-ink">{{ $e['role'] ?: 'Role not given' }}</span>, {{ $e['organization'] }} · {{ Countries::name($e['country']) }}
                                <span class="text-muted">{{ $e['start'] }}–{{ $e['end'] ?: 'present' }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($lead->african_ties && ($lead->source !== 'submission' || $joinedWith))
                <section class="card p-5 text-sm">
                    <h2 class="font-sans text-sm font-semibold">African affiliations</h2>
                    <ul class="mt-3 space-y-1.5">
                        @foreach ($lead->african_ties as $t)
                            <li>{{ $t['institution'] ?? Countries::name($t['country']) }} · {{ Countries::name($t['country']) }}
                                @if ($t['years'])<span class="text-muted">· {{ min($t['years']) }}{{ max($t['years']) != min($t['years']) ? '–'.max($t['years']) : '' }}</span>@endif
                                <span class="text-xs text-muted">({{ $t['source'] === 'self' ? 'stated by them' : $t['source'] }}{{ isset($t['kind']) ? ', '.str_replace('_', ' ', $t['kind']) : '' }})</span></li>
                        @endforeach
                    </ul>
                    @if ($lead->source === 'openalex' && ! $lead->africanEducation())
                        <p class="mt-3 text-xs text-muted">From publication affiliations only. This can be a visiting position or a collaboration, so confirm the tie before approving.</p>
                    @endif
                </section>
            @endif
        </aside>
    </div>
</x-admin::layout>
