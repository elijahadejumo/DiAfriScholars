<x-catalog::layouts.app title="Privacy">
    @include('catalog::partials.page-header', [
        'eyebrow' => 'Privacy',
        'title' => 'Privacy notice',
        'lede' => 'What we collect, where it comes from, and how to correct or remove a record.',
    ])

    <div class="container-page py-12">
        <article class="prose-page">
            <p class="not-prose mb-8 rounded-md border border-ocean-100 bg-ocean-50 px-4 py-3 text-sm text-ocean-700">
                <strong>Draft.</strong> This notice must be reviewed by someone qualified in data protection (including GDPR) before any real record is published.
            </p>

            <h2>What we collect</h2>
            <p>Only public professional information: name, current position and institution, African-tie evidence, fields, education, and links to public profiles such as ORCID and OpenAlex. Every record stores the URL and exact quote of each source it relies on.</p>

            <h2>What we never collect</h2>
            <p>Personal email, phone number, home address, date of birth, family details, immigration or visa status, religion or health information. We never infer nationality, ethnicity or heritage from a name, photo, language or surname.</p>

            <h2>Photos</h2>
            <p>Photos are optional. Some profiles show a photo the person already uses publicly, such as on Wikimedia Commons or their staff page; we do not copy those, the profile links to the image on its original site and names that site. A photo can also be uploaded with a submission, with the uploader confirming they may share it. Uploads are re-saved to remove hidden data such as location, kept private until a maintainer approves them, and deleted if the submission is rejected or the profile removed. Anyone can ask for a photo to be removed with the “Correct or remove this profile” link.</p>

            <h2>Joining with LinkedIn</h2>
            <p>Researchers can add themselves by signing in with LinkedIn. LinkedIn shares only the person’s name, photo and email address. We keep the name and the domain of a verified email (such as gmu.edu), never the full address and never LinkedIn’s access token. If the person chooses, their LinkedIn photo is copied, cleaned of hidden data and kept privately until a maintainer approves the profile. To suggest their ties, we search ORCID and OpenAlex for public records under their name; the person chooses which, if any, are theirs.</p>

            <h2>Connect and signing in with ORCID</h2>
            <p>Researchers who are listed can say what they are open to, such as mentoring or examining, after signing in with ORCID. From ORCID we receive only the person’s ORCID iD and name, which are kept in a session cookie until they sign out; we do not keep ORCID’s access token. What they set is public on their profile until they switch it off, delete it, or it lapses after 12 months. A visitor who never signs in gets no cookie beyond the standard one that protects forms.</p>

            <h2>Where it comes from</h2>
            <p>Official institutional pages, OpenAlex, ORCID, Wikidata (only with a cited reference), public fellowship rosters, and submissions from the scholars themselves. We do not scrape Google Scholar or LinkedIn.</p>

            <h2>This website</h2>
            <p>There are no analytics and no tracking cookies. Fonts are served from this site. Profile photos load from the site that publishes them, so that site can see your IP address when a photo appears; we tell it nothing else, not even which page you were on.</p>

            <h2 id="correct-or-remove" class="scroll-mt-24">Correct or remove a record</h2>
            <p>If you are listed and want a correction or removal, use the “Correct or remove this profile” link on your profile, or <a href="{{ route('contribute.form') }}">the contribution form</a>. You can also email <a href="mailto:{{ config('catalog.contact_email') }}">{{ config('catalog.contact_email') }}</a>. Requests are handled privately, never in a public issue. When a record is removed, the person is added to a suppression list so they are never added again.</p>
        </article>
    </div>
</x-catalog::layouts.app>
