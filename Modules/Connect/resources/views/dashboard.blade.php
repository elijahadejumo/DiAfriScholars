@php
    use Modules\Scholars\Enums\OpenTo;

    $selected = old('open_to', $profile?->open_to ?? []);
@endphp

<x-catalog::layouts.app title="Your Connect settings">
    <section class="border-b border-line bg-mist">
        <div class="container-page flex flex-wrap items-end justify-between gap-4 py-10">
            <div>
                <p class="eyebrow">Connect</p>
                <h1 class="mt-3 text-3xl font-semibold">{{ $scholar?->name ?? $name ?? 'Your Connect settings' }}</h1>
                <p class="mt-2 text-sm text-muted">Signed in with ORCID as <span class="font-mono">{{ $orcid }}</span></p>
            </div>
            <form method="post" action="{{ route('connect.sign-out') }}">@csrf<button class="btn-secondary">Sign out</button></form>
        </div>
    </section>

    <div class="container-page py-10">
        @include('connect::partials.status')

        @if (! $scholar)
            <div class="card max-w-2xl p-6">
                @if ($pending)
                    <p class="font-semibold text-ink">Your profile is waiting for review.</p>
                    <p class="mt-2 text-body">A maintainer checks every new profile against public sources. Once it is published, come back here to say what you are open to.</p>
                @else
                    <p class="font-semibold text-ink">You are not in the directory yet.</p>
                    <p class="mt-2 text-body">Connect is for listed researchers. Add yourself first; your ORCID iD is filled in, and the reviewer will see that you signed in with it. Once your profile is published, come back here.</p>
                    <a href="{{ route('contribute.form', ['kind' => 'add', 'self' => 1]) }}" class="btn-primary mt-5">Add my profile</a>
                @endif
                <p class="mt-4 text-sm text-muted">Already listed under a different ORCID iD, or without one? Use <a href="{{ route('contribute.form', ['kind' => 'update']) }}" class="link">the update form</a> to add the right iD to your profile.</p>
            </div>
        @else
            <div class="grid gap-8 lg:grid-cols-12">
                <form method="post" action="{{ route('connect.me.update') }}" class="space-y-6 lg:col-span-8">
                    @csrf @method('put')

                    <section class="card p-6">
                        <h2 class="font-sans text-base font-semibold">What are you open to?</h2>
                        <p class="mt-1 text-sm text-muted">Untick anything that no longer applies, for example once a PhD place is filled.</p>
                        <div class="mt-4 grid gap-2 sm:grid-cols-2">
                            @foreach (OpenTo::cases() as $o)
                                <label class="flex items-center gap-3 rounded-md border border-line px-4 py-3 text-ink has-[:checked]:border-forest-300 has-[:checked]:bg-forest-50">
                                    <input type="checkbox" name="open_to[]" value="{{ $o->value }}" class="size-4 accent-forest-700" @checked(in_array($o->value, $selected, true))>
                                    {{ $o->label() }}
                                </label>
                            @endforeach
                        </div>
                        @error('open_to.*')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
                    </section>

                    <section class="card space-y-5 p-6">
                        <div>
                            <label for="note" class="field-label">Short note <span class="font-normal normal-case">(optional, 280 characters)</span></label>
                            <textarea id="note" name="note" rows="3" maxlength="280" class="input" placeholder="e.g. Taking one or two PhD students in development economics from September 2027.">{{ old('note', $profile?->note) }}</textarea>
                            @error('note')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="contact_url" class="field-label">How to reach you <span class="font-normal normal-case">(optional link)</span></label>
                            <input id="contact_url" name="contact_url" type="url" value="{{ old('contact_url', $profile?->contact_url ?? ($scholar->links['homepage'] ?? '')) }}" class="input" placeholder="https://… your staff page, lab page or booking page">
                            <p class="mt-1 text-xs text-muted">We do not show email addresses. Link to a page that says how to contact you.</p>
                            @error('contact_url')<p class="mt-1 text-sm text-red-700">{{ $message }}</p>@enderror
                        </div>
                    </section>

                    <div class="flex flex-wrap items-center gap-3">
                        <button class="btn-primary px-6">Save</button>
                        <p class="text-sm text-muted">Saving shows it on your profile at once and keeps it for 12 months.</p>
                    </div>
                </form>

                <aside class="space-y-4 lg:col-span-4">
                    <section class="card p-6">
                        <h2 class="font-sans text-sm font-semibold">Status</h2>
                        @if (! $profile)
                            <p class="mt-2 text-sm text-body">Nothing set yet. Your profile shows no Connect section.</p>
                        @else
                            @php
                                [$label, $tone] = match (true) {
                                    (bool) $profile->hidden_at => ['Hidden by a maintainer', 'bg-red-50 text-red-800 ring-red-100'],
                                    $profile->paused => ['Switched off', 'bg-mist text-muted ring-line'],
                                    $profile->isExpired() => ['Expired', 'bg-amber-50 text-amber-900 ring-amber-100'],
                                    ! $profile->signals() => ['Nothing switched on', 'bg-mist text-muted ring-line'],
                                    default => ['Showing on your profile', 'bg-forest-50 text-forest-800 ring-forest-100'],
                                };
                            @endphp
                            <p class="mt-3"><span class="tag ring-1 {{ $tone }}">{{ $label }}</span></p>
                            @if ($profile->hidden_at)
                                <p class="mt-2 text-sm text-body">Reason: {{ $profile->hidden_reason }}. Use the <a href="{{ route('contribute.form', ['kind' => 'update']) }}" class="link">update form</a> if this is a mistake.</p>
                            @endif
                            <p class="mt-3 text-sm text-body">
                                {{ $profile->isExpired() ? 'Expired on' : 'Shows until' }} <strong>{{ $profile->expires_at->format('j F Y') }}</strong>.
                            </p>

                            <div class="mt-4 space-y-2">
                                @unless ($profile->paused)
                                    <form method="post" action="{{ route('connect.me.renew') }}">@csrf<button class="btn-secondary w-full">Renew for 12 months</button></form>
                                @endunless
                                <form method="post" action="{{ route('connect.me.pause') }}">@csrf
                                    <button class="btn-secondary w-full">{{ $profile->paused ? 'Switch back on' : 'Switch everything off' }}</button>
                                </form>
                                <form method="post" action="{{ route('connect.me.destroy') }}" onsubmit="return confirm('Delete your Connect entry? Your directory profile stays as it is.')">
                                    @csrf @method('delete')
                                    <button class="w-full rounded-md px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Delete my Connect entry</button>
                                </form>
                            </div>
                        @endif
                    </section>
                    <p class="px-1 text-sm text-muted">
                        <a href="{{ route('scholars.show', $scholar) }}" class="link">View your profile</a>.
                        To correct the profile itself, use <a href="{{ route('contribute.form', ['kind' => 'update']) }}" class="link">the update form</a>.
                    </p>
                </aside>
            </div>
        @endif
    </div>
</x-catalog::layouts.app>
