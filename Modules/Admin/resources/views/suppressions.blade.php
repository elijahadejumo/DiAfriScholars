<x-admin::layout title="Suppression list">
    <h1 class="text-3xl font-semibold">Suppression list</h1>
    <p class="mt-1 text-sm text-muted">People who asked to be removed. Imports and submissions that match an ORCID iD, OpenAlex ID, or name plus institution are skipped.</p>

    <form method="post" action="{{ route('admin.suppressions.store') }}" class="card mt-6 grid gap-3 p-5 sm:grid-cols-6">
        @csrf
        <input name="name" class="input sm:col-span-2" placeholder="Name" aria-label="Name">
        <input name="organization" class="input sm:col-span-2" placeholder="Institution" aria-label="Institution">
        <input name="orcid" class="input" placeholder="ORCID iD" aria-label="ORCID iD">
        <input name="openalex" class="input" placeholder="OpenAlex ID" aria-label="OpenAlex ID">
        <input name="reason" class="input sm:col-span-5" placeholder="Reason" aria-label="Reason">
        <button class="btn-secondary">Add</button>
    </form>

    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-line bg-mist text-xs font-semibold tracking-wide text-muted uppercase"><tr><th class="px-4 py-3">Person</th><th class="px-4 py-3">IDs</th><th class="px-4 py-3">Reason</th><th class="px-4 py-3">Added</th><th></th></tr></thead>
            <tbody class="divide-y divide-line bg-white">
                @forelse ($suppressions as $s)
                    <tr>
                        <td class="px-4 py-3 text-ink">{{ $s->name ?: '—' }} <span class="text-muted">{{ $s->organization }}</span></td>
                        <td class="px-4 py-3 text-muted">{{ collect([$s->orcid, $s->openalex])->filter()->implode(' · ') ?: '—' }}</td>
                        <td class="px-4 py-3 text-muted">{{ $s->reason }}</td>
                        <td class="px-4 py-3 text-muted">{{ $s->created_at->format('j M Y') }}</td>
                        <td class="px-4 py-3 text-right">
                            <form method="post" action="{{ route('admin.suppressions.destroy', $s) }}" onsubmit="return confirm('Allow this person to be added again?')">@csrf @method('DELETE')<button class="text-xs text-red-700">Lift</button></form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-muted">Nobody has been suppressed.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $suppressions->links() }}</div>
</x-admin::layout>
