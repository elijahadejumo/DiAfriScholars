<x-catalog::layouts.app title="Contribute">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Contribute',
        'title' => 'Contribute',
        'lede' => 'Anyone can propose a scholar or a correction. Every contribution goes through the same evidence checks and human review.',
    ])

    <div class="container-page grid gap-6 py-12 md:grid-cols-2">
        @foreach ([
            ['join', 'Add yourself', 'Sign in with LinkedIn or ORCID. We look up your degrees and positions at African institutions in public research records, so you only confirm them. It takes about a minute.', 'A maintainer reviews every profile before it goes live.', ['Join DiAfriScholars', route('join.start')]],
            ['add', 'Add someone else', 'Suggest a researcher. You will be asked for a name, one public link for their current role, and one for their tie to an African country. It takes about two minutes.', 'Submissions stay private and are reviewed before anything is published.', ['Add a scholar', route('contribute.form')]],
            ['correct', 'Correct or remove a profile', 'Use the “Correct or remove this profile” link on any profile. Corrections and removals are handled privately, and removals are permanent.', null, ['Browse profiles', route('scholars.index')]],
            ['nominate', 'Nominate a Scholar of the Month', 'Nominate a scholar who is already in the directory. The maintainer chooses, rotating across fields, regions, career stages and genders. A living scholar is featured only after they approve the text.', null, ['Open a nomination on GitHub', rtrim(config('catalog.repository_url'), '/').'/issues/new?template=nominate-feature.yml']],
            ['code', 'Improve the code or docs', 'The project is open source. Code, documentation and site changes go through ordinary public pull requests.', null, ['View the repository', config('catalog.repository_url')]],
        ] as [$id, $title, $text, $note, $cta])
            <section id="{{ $id }}" class="card scroll-mt-24 p-7">
                <h2 class="text-2xl font-semibold">{{ $title }}</h2>
                <p class="mt-3 leading-relaxed">{{ $text }}</p>
                @if ($note)
                    <p class="mt-4 rounded-md bg-mist px-4 py-3 text-sm text-muted">{{ $note }}</p>
                @endif
                @if ($cta)
                    <a href="{{ $cta[1] }}" @class(['mt-5', 'btn-primary' => in_array($id, ['join', 'add'], true), 'btn-secondary' => ! in_array($id, ['join', 'add'], true)])>{{ $cta[0] }}</a>
                @endif
            </section>
        @endforeach
    </div>
</x-catalog::layouts.app>
