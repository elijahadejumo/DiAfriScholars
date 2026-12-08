<x-admin::layout title="Activity">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">Activity</h1>
            <p class="mt-1 text-sm text-muted">Every change made in admin, and every sign-in, newest first.</p>
        </div>
        <form method="get" class="flex gap-2">
            <select name="user" class="input w-56" aria-label="Filter by person" onchange="this.form.submit()">
                <option value="">Everyone</option>
                @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request()->integer('user') === $u->id)>{{ $u->name }}</option>@endforeach
            </select>
            <noscript><button class="btn-secondary">Filter</button></noscript>
        </form>
    </div>
    <div class="card mt-6 overflow-x-auto">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-line bg-mist text-xs font-semibold tracking-wide text-muted uppercase">
                <tr><th class="px-4 py-3">When</th><th class="px-4 py-3">Who</th><th class="px-4 py-3">What</th></tr>
            </thead>
            <tbody class="divide-y divide-line bg-white">
                @forelse ($entries as $a)
                    <tr>
                        <td class="px-4 py-3 whitespace-nowrap text-muted" title="{{ $a->created_at->toDayDateTimeString() }}">{{ $a->created_at->diffForHumans() }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-medium text-ink">{{ $a->user_name }}</td>
                        <td class="px-4 py-3 text-body">{{ $a->summary }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-10 text-center text-muted">Nothing yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $entries->links() }}</div>
</x-admin::layout>
