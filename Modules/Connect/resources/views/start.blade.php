@php use Modules\Scholars\Enums\OpenTo; @endphp

<x-catalog::layouts.app title="Connect: for researchers">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Connect',
        'title' => 'Say what you are open to',
        'lede' => 'If you are in the directory, you can tell students and colleagues what you are open to. You set it, change it, switch it off or delete it whenever you like.',
    ])

    <div class="container-page grid gap-12 py-12 lg:grid-cols-12">
        <div class="lg:col-span-7">
            @include('connect::partials.status')

            <ol class="space-y-6">
                @foreach ([
                    ['Sign in with ORCID', 'This proves it is you. We only receive your ORCID iD and name: no password, no email, nothing else from your record.'],
                    ['Choose what you are open to', 'Any of: '.collect(OpenTo::cases())->map->label()->map(fn ($l) => strtolower($l))->join(', ', ' or ').'. Add a short note and a link where people can reach you, such as your staff page.'],
                    ['It shows on your profile at once', 'No review needed. It stays for 12 months unless you renew it, so nothing goes stale.'],
                    ['Change it any time', 'Switch off one item when a place is filled, switch everything off for a while, or delete your Connect entry completely.'],
                ] as $i => [$title, $text])
                    <li class="flex gap-4">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-forest-50 font-semibold text-forest-800 ring-1 ring-forest-100">{{ $i + 1 }}</span>
                        <div>
                            <p class="font-semibold text-ink">{{ $title }}</p>
                            <p class="mt-1 text-body">{{ $text }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>

            <div class="mt-10">
                @if ($configured)
                    <a href="{{ route('connect.sign-in') }}" class="btn-primary gap-2 px-6 py-3">
                        <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#A6CE39"/><path fill="#fff" d="M8.3 17.3H6.8V7.2h1.5v10.1zm2.2 0V7.2h4c3.8 0 5.5 2.7 5.5 5.1 0 2.6-2.1 5.1-5.5 5.1h-4zm1.5-1.4h2.4c3.4 0 4.2-2.6 4.2-3.7 0-1.8-1.1-3.7-4.2-3.7H12v7.4zM8.5 5.1c0 .5-.4 1-1 1s-1-.4-1-1 .4-1 1-1 1 .5 1 1z"/></svg>
                        Sign in with ORCID
                    </a>
                @else
                    <div class="rounded-md border border-line bg-mist p-5">
                        <p class="font-semibold text-ink">Opening soon</p>
                        <p class="mt-1 text-sm text-body">Signing in with ORCID is not open yet. In the meantime, you can <a href="{{ route('contribute.form', ['kind' => 'add', 'self' => 1]) }}" class="link">add or update your profile</a> through the form.</p>
                    </div>
                @endif
            </div>
        </div>

        <aside class="lg:col-span-5">
            <div class="card p-6">
                <p class="font-semibold text-ink">Not in the directory yet?</p>
                <p class="mt-2 text-sm text-body">Connect is for listed researchers. Sign in anyway and we will take you to the form with your ORCID iD filled in, or <a href="{{ route('contribute.form') }}" class="link">add yourself here</a>. A maintainer checks every new profile.</p>
            </div>
            <div class="card mt-4 p-6">
                <p class="font-semibold text-ink">Looking for someone?</p>
                <p class="mt-2 text-sm text-body">See researchers who are open to supervising, mentoring, examining and more.</p>
                <a href="{{ route('connect.index') }}" class="link mt-3 inline-block text-sm font-medium">Browse who is open →</a>
            </div>
        </aside>
    </div>
</x-catalog::layouts.app>
