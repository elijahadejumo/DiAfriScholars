<x-admin::layout title="Connect">
    <h1 class="text-3xl font-semibold">Connect</h1>
    <p class="mt-1 text-sm text-muted">What researchers say they are open to. Only they set it, after signing in with ORCID. You can hide an entry on misuse; you cannot edit it.</p>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-line bg-mist text-xs text-muted uppercase">
                <tr><th class="px-4 py-3">Researcher</th><th class="px-4 py-3">Open to</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Expires</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-line">
                @forelse ($profiles as $p)
                    <tr class="align-top">
                        <td class="px-4 py-3">
                            <a href="{{ route('scholars.show', $p->scholar) }}" class="font-medium text-ink hover:underline" target="_blank">{{ $p->scholar->name }}</a>
                            @if ($p->note)<p class="mt-1 max-w-sm text-xs text-muted">“{{ $p->note }}”</p>@endif
                            @if ($p->contact_url)<p class="mt-1 max-w-sm truncate text-xs"><a href="{{ $p->contact_url }}" class="text-ocean-600" target="_blank" rel="noopener nofollow">{{ $p->contact_url }}</a></p>@endif
                        </td>
                        <td class="px-4 py-3">{{ collect($p->signals())->map->label()->join(', ') ?: '—' }}</td>
                        <td class="px-4 py-3">
                            @if ($p->hidden_at) <span class="text-red-700">Hidden</span><p class="text-xs text-muted">{{ $p->hidden_reason }}</p>
                            @elseif ($p->paused) Switched off
                            @elseif ($p->isExpired()) Expired
                            @else <span class="text-forest-700">Live</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $p->expires_at->format('j M Y') }}</td>
                        <td class="px-4 py-3">
                            @if ($p->hidden_at)
                                <form method="post" action="{{ route('admin.connect.unhide', $p) }}">@csrf<button class="btn-secondary py-1.5 text-xs">Show again</button></form>
                            @else
                                <form method="post" action="{{ route('admin.connect.hide', $p) }}" class="flex gap-2">@csrf
                                    <label class="sr-only" for="reason-{{ $p->id }}">Reason</label>
                                    <input id="reason-{{ $p->id }}" name="reason" required class="input py-1.5 text-xs" placeholder="Reason">
                                    <button class="btn-secondary py-1.5 text-xs">Hide</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-8 text-center text-muted">No one has joined Connect yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-6">{{ $profiles->links() }}</div>
</x-admin::layout>
