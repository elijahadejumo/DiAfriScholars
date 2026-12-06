<x-admin::layout title="Scholars">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">Scholars</h1>
            <p class="mt-1 text-sm text-muted">A photo is optional. Without one, the profile shows an avatar.</p>
        </div>
        <form method="get" class="flex gap-2"><input name="q" value="{{ request('q') }}" class="input w-64" placeholder="Name or institution" aria-label="Search"><button class="btn-secondary">Search</button></form>
    </div>
    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[700px] text-left text-sm">
            <thead class="border-b border-line bg-mist text-xs font-semibold tracking-wide text-muted uppercase">
                <tr><th class="px-4 py-3">Name</th><th class="px-4 py-3">Position</th><th class="px-4 py-3">Last verified</th><th class="px-4 py-3"></th></tr>
            </thead>
            <tbody class="divide-y divide-line bg-white">
                @forelse ($scholars as $s)
                    <tr>
                        <td class="px-4 py-3">
                            <span class="flex items-center gap-3">
                                <x-catalog::avatar :scholar="$s" size="sm" />
                                <span><a href="{{ route('admin.scholars.edit', $s) }}" class="font-medium text-ink hover:underline">{{ $s->name }}</a> <x-catalog::track-badge :track="$s->track" class="ml-1" /></span>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-muted">{{ $s->rank }}, {{ $s->organization }}</td>
                        <td class="px-4 py-3 text-muted">{{ $s->last_verified->format('j M Y') }}</td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('scholars.show', $s) }}" target="_blank" class="text-ocean-600">View →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-10 text-center text-muted">No published scholars yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $scholars->links() }}</div>
</x-admin::layout>
