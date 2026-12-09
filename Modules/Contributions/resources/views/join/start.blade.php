<x-catalog::layouts.app title="Join DiAfriScholars" description="Researchers with ties to Africa: add yourself to the directory in about a minute.">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Join',
        'title' => 'Add yourself in about a minute',
        'lede' => 'For researchers, PhD students to professors, with a tie to an African country who study or work outside Africa. Sign in, confirm what we find, and a maintainer reviews it.',
    ])

    <div class="container-page grid gap-12 py-12 lg:grid-cols-12">
        <div class="lg:col-span-7">
            @include('connect::partials.status')

            <ol class="space-y-6">
                @foreach ([
                    ['Sign in', 'With LinkedIn or ORCID. This shows the reviewer it is really you. We never post anything to your accounts.'],
                    ['Confirm your African tie', 'We look you up on ORCID and OpenAlex, then show the degrees and positions at African institutions that we find. Tick yours. If nothing turns up, pick your university from a list.'],
                    ['Check your current role', 'Your institution and position, for example PhD student at George Mason University.'],
                    ['A maintainer reviews it', 'Nothing appears on the site until it has been checked.'],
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

            <div class="mt-10 flex flex-wrap gap-3">
                @if ($linkedIn)
                    <a href="{{ route('join.linkedin') }}" class="btn gap-2 bg-[#0A66C2] px-6 py-3 text-white hover:bg-[#004182]">
                        <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M20.45 20.45h-3.56v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.34V9h3.42v1.56h.05c.48-.9 1.64-1.85 3.37-1.85 3.6 0 4.27 2.37 4.27 5.46v6.28zM5.34 7.43a2.06 2.06 0 1 1 0-4.13 2.06 2.06 0 0 1 0 4.13zM7.12 20.45H3.56V9h3.56v11.45zM22.22 0H1.77C.79 0 0 .77 0 1.73v20.54C0 23.23.79 24 1.77 24h20.45c.98 0 1.78-.77 1.78-1.73V1.73C24 .77 23.2 0 22.22 0z"/></svg>
                        Join with LinkedIn
                    </a>
                @endif
                @if ($orcid)
                    <a href="{{ route('connect.sign-in', ['next' => 'join']) }}" class="btn-secondary gap-2 px-6 py-3">
                        <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#A6CE39"/><path fill="#fff" d="M8.3 17.3H6.8V7.2h1.5v10.1zm2.2 0V7.2h4c3.8 0 5.5 2.7 5.5 5.1 0 2.6-2.1 5.1-5.5 5.1h-4zm1.5-1.4h2.4c3.4 0 4.2-2.6 4.2-3.7 0-1.8-1.1-3.7-4.2-3.7H12v7.4zM8.5 5.1c0 .5-.4 1-1 1s-1-.4-1-1 .4-1 1-1 1 .5 1 1z"/></svg>
                        Join with ORCID
                    </a>
                @endif
                @unless ($linkedIn || $orcid)
                    <div class="rounded-md border border-line bg-mist p-5">
                        <p class="font-semibold text-ink">Opening soon</p>
                        <p class="mt-1 text-sm text-body">Signing in is not open yet. In the meantime, you can <a href="{{ route('contribute.form', ['kind' => 'add', 'self' => 1]) }}" class="link">add yourself through the form</a>.</p>
                    </div>
                @endunless
            </div>
        </div>

        <aside class="lg:col-span-5">
            <div class="card p-6 text-sm">
                <p class="font-semibold text-ink">What we receive</p>
                <p class="mt-2 text-body">From LinkedIn: your name, photo and email address. We keep only your name and your email’s domain (such as gmu.edu), which helps confirm where you work. LinkedIn does not share your education, so we look for it in public research records instead.</p>
                <p class="mt-2 text-body">From ORCID: your ORCID iD and name. <a href="{{ route('privacy') }}" class="link">Privacy notice</a></p>
            </div>
            <div class="card mt-4 p-6 text-sm">
                <p class="font-semibold text-ink">Adding someone else?</p>
                <p class="mt-2 text-body">Use the <a href="{{ route('contribute.form') }}" class="link">contribution form</a> with public links for their role and their tie.</p>
            </div>
        </aside>
    </div>
</x-catalog::layouts.app>
