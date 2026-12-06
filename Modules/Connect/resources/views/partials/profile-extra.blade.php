{{-- Included on the public profile by the Catalog module, when Connect is installed. --}}
@php($p = \Modules\Connect\Models\ConnectProfile::where('scholar_id', $scholar->id)->live()->first())
@if ($p)
    @if ($p->note)<p class="mt-3 text-body">“{{ $p->note }}”</p>@endif
    <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
        @if ($p->contact_url)<a href="{{ $p->contact_url }}" class="link font-medium" rel="noopener nofollow">How to reach {{ \Illuminate\Support\Str::before($scholar->name, ' ') }} ↗</a>@endif
        <span class="text-muted">Set by {{ \Illuminate\Support\Str::before($scholar->name, ' ') }}, signed in with ORCID · updated {{ $p->renewed_at->format('j M Y') }}</span>
    </p>
@endif
