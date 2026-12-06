<x-catalog::layouts.app title="About & methodology">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'About',
        'title' => 'About & methodology',
        'lede' => 'An open-source directory of African researchers and scientists working outside Africa, at every career stage, where every entry links to the public evidence behind it.',
    ])

    <div class="container-page grid gap-12 py-12 lg:grid-cols-12">
        <nav class="hidden lg:col-span-3 lg:block" aria-label="On this page">
            <ul class="sticky top-24 space-y-2 border-l border-line pl-4 text-sm">
                @foreach (['eligibility' => 'Who is eligible', 'tracks' => 'Career stages', 'tie' => 'African-tie evidence', 'process' => 'How records are made', 'currency' => 'Keeping records current', 'credits' => 'Credits & licences'] as $id => $label)
                    <li><a href="#{{ $id }}" class="text-muted hover:text-forest-700">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>

        <article class="prose-page min-w-0 lg:col-span-9">
            <p>DiAfriScholars sets itself apart from other directories in four ways. It is <strong>open</strong>: code and data are both openly licensed and downloadable. It covers <strong>every career stage</strong>, not only professors. It is <strong>evidence-backed</strong>: every record cites public sources for the person’s current role and African tie. And it stays <strong>current</strong>: records refresh from OpenAlex and ORCID and are rechecked on a schedule.</p>

            <h2 id="eligibility" class="scroll-mt-24">Who is eligible</h2>
            <p>A person is eligible when they currently hold a research role outside Africa and have a documented personal tie to an African country. “African country” means any of the 54 UN member states in Africa, North Africa included. “Outside Africa” means the country of the person’s current primary affiliation is not an African country.</p>
            <p>Not included: undergraduates, master’s students, professionals with no research output, and anyone whose only evidence is a name. <strong>A name, photo, language or surname is never evidence</strong> of nationality, ethnicity or heritage.</p>

            <h2 id="tracks" class="scroll-mt-24">Career stages</h2>
            <div class="not-prose card mb-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-line bg-mist text-xs font-semibold tracking-wide text-muted uppercase">
                        <tr><th class="px-4 py-3">Stage</th><th class="px-4 py-3">Who</th><th class="px-4 py-3">Evidence for the role</th></tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ([
                            ['Faculty', 'Tenure-line, teaching, clinical and emeritus faculty', 'Official faculty or department page'],
                            ['Research scientists', 'Permanent researchers at national labs, institutes, agencies and nonprofits', 'Institution staff page'],
                            ['Industry researchers', 'Research scientists and engineers at corporate labs who publish or patent', 'Team page, or recent works in OpenAlex or ORCID'],
                            ['Postdocs & fellows', 'Postdocs and research fellows', 'Institution page or ORCID employment entry'],
                            ['Doctoral researchers', 'PhD students and candidates, who join only through their own submission', 'Institution page or ORCID, submitted by the person'],
                            ['Legacy', 'Pioneers who have died', 'Published obituary or biography'],
                        ] as [$a, $b, $c])
                            <tr><td class="px-4 py-3 font-medium text-ink">{{ $a }}</td><td class="px-4 py-3">{{ $b }}</td><td class="px-4 py-3 text-muted">{{ $c }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <h2 id="tie" class="scroll-mt-24">African-tie evidence</h2>
            <ul>
                <li><strong>Roster:</strong> listed by a programme that requires African birth, such as a diaspora fellowship.</li>
                <li><strong>Education:</strong> a degree from an institution in an African country, on an official bio or CV.</li>
                <li><strong>Birth or upbringing:</strong> stated on an official bio, an institutional news story or a first-person interview.</li>
                <li><strong>Self-declared:</strong> the person’s own submission, with ownership shown by ORCID sign-in or an institutional email. This is how heritage and second-generation scholars join.</li>
                <li><strong>Earlier African affiliation:</strong> a lead only, never enough on its own.</li>
            </ul>

            <h2 id="process" class="scroll-mt-24">How records are made</h2>
            <ol>
                <li><strong>Leads.</strong> People worth checking come from OpenAlex, fellowship rosters, Wikidata and contributions. A lead is not a claim about anyone, and leads are never public.</li>
                <li><strong>Evidence.</strong> An evidence agent looks for official pages for the current role and the African tie and quotes them exactly. Its output is only a proposal.</li>
                <li><strong>Checks.</strong> Code confirms every link uses HTTPS, resolves and contains its quote; the current country is outside Africa; every tie country is in Africa; and the person is not on the removal list.</li>
                <li><strong>Human review.</strong> A maintainer approves or rejects every record before it is published.</li>
            </ol>

            <h2 id="currency" class="scroll-mt-24">Keeping records current</h2>
            <p>Records are rechecked when their last verification is older than twelve months, or when OpenAlex reports a change of institution. A broken link is not taken as a departure: a record changes only when new evidence passes the same checks and review. Removal requests are honoured promptly and are permanent.</p>

            <h2 id="credits" class="scroll-mt-24">Credits & licences</h2>
            <p>Code is released under the MIT licence. The published dataset is released under CC BY 4.0, attributed to “DiAfriScholars contributors”. The directory uses data from <a href="https://openalex.org">OpenAlex</a> and <a href="https://www.wikidata.org">Wikidata</a>, both CC0. Maps are drawn from <a href="https://www.naturalearthdata.com">Natural Earth</a> (public domain). The design draws on VietProfs, a public directory of the Vietnamese academic diaspora.</p>
        </article>
    </div>
</x-catalog::layouts.app>
