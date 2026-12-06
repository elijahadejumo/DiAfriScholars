{{-- Catalog listing. Expects $scholars (iterable of Scholar). --}}
<div class="card overflow-hidden">
    <table class="w-full text-left text-sm">
        <thead class="hidden border-b border-line bg-mist text-xs font-semibold tracking-wide text-muted uppercase md:table-header-group">
            <tr>
                <th scope="col" class="px-5 py-3">Name</th>
                <th scope="col" class="px-5 py-3">Position &amp; institution</th>
                <th scope="col" class="hidden px-5 py-3 xl:table-cell">Fields</th>
                <th scope="col" class="px-5 py-3">Based in</th>
                <th scope="col" class="px-5 py-3">African tie</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            @foreach ($scholars as $s)
                <tr class="group block px-5 py-4 transition-colors hover:bg-forest-50/40 md:table-row md:p-0">
                    <td class="block md:table-cell md:px-5 md:py-4">
                        <div class="flex items-center gap-3">
                            <span class="hidden sm:block"><x-catalog::avatar :scholar="$s" size="sm" /></span>
                            <div>
                                <a href="{{ route('scholars.show', $s) }}" class="font-semibold text-ink group-hover:text-forest-800 hover:underline hover:underline-offset-4">{{ $s->name }}</a>
                                <div class="mt-1"><x-catalog::track-badge :track="$s->track" /></div>
                            </div>
                        </div>
                    </td>
                    <td class="mt-2 block md:mt-0 md:table-cell md:px-5 md:py-4">
                        <div class="text-ink">{{ $s->rank }}</div>
                        <div class="text-muted">{{ $s->organization }}</div>
                    </td>
                    <td class="hidden max-w-56 px-5 py-4 text-muted xl:table-cell">{{ implode(', ', $s->fields ?? []) }}</td>
                    <td class="mt-1 inline-block pr-4 text-muted md:mt-0 md:table-cell md:px-5 md:py-4 md:text-body">
                        <span class="md:hidden">Based in </span>{{ $s->country_name }}
                    </td>
                    <td class="inline-block md:table-cell md:px-5 md:py-4">
                        <span class="md:hidden text-muted">· Tie: </span>
                        @foreach ($s->tie_countries as $code)
                            <a href="{{ route('country.show', strtolower($code)) }}" class="font-medium text-forest-700 hover:underline hover:underline-offset-4">{{ \Modules\Scholars\Support\Countries::name($code) }}</a>@if (! $loop->last), @endif
                        @endforeach
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
