@php use Modules\Scholars\Support\Countries; @endphp

<x-admin::layout title="Import">
    <h1 class="text-3xl font-semibold">Find and import scholars</h1>
    <p class="mt-1 text-sm text-muted">Everything imported lands in the private review queue. Nothing is published automatically.</p>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <section class="card p-6">
            <h2 class="font-sans text-base font-semibold">Run a discovery</h2>
            <form method="post" action="{{ route('admin.import.run') }}" class="mt-4 space-y-4">
                @csrf
                <fieldset class="space-y-2 text-sm text-body">
                    <label class="flex items-start gap-2"><input type="radio" name="job" value="orcid-alumni" checked class="mt-1 accent-forest-700"> <span><strong class="text-ink">Studied in Africa, works abroad</strong> (ORCID). Finds people with a degree from an African university and a current job outside Africa. Best quality.</span></label>
                    <label class="flex items-start gap-2"><input type="radio" name="job" value="openalex" class="mt-1 accent-forest-700"> <span><strong class="text-ink">Published from Africa, now abroad</strong> (OpenAlex). Large pool, but includes visiting researchers, so review carefully.</span></label>
                    <label class="flex items-start gap-2"><input type="radio" name="job" value="enrich" class="mt-1 accent-forest-700"> <span><strong class="text-ink">Enrich open leads</strong> with ORCID education and employment, and re-score them.</span></label>
                </fieldset>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="field-label" for="country">African country</label>
                        <select id="country" name="country" class="input"><option value="">All 54 countries</option>@foreach (Countries::african() as $c => $n)<option value="{{ $c }}">{{ $n }}</option>@endforeach</select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="field-label" for="area">Fields <span class="font-normal normal-case">(OpenAlex runs only)</span></label>
                        <select id="area" name="area" class="input">
                            <option value="">All fields</option>
                            <option value="social">Social sciences, humanities, economics and business</option>
                            <option value="20">Economics, econometrics and finance</option>
                            <option value="14">Business, management and accounting</option>
                            <option value="33">Social sciences (politics, sociology, law, education, geography)</option>
                            <option value="12">Arts and humanities</option>
                            <option value="32">Psychology</option>
                        </select>
                    </div>
                    <div><label class="field-label" for="limit">Maximum new leads</label><input id="limit" name="limit" type="number" value="50" min="1" max="500" class="input"></div>
                </div>
                <button class="btn-primary">Start</button>
                <p class="text-xs text-muted">Runs in the background. For large runs, use the command line: <code>php artisan pipeline:orcid-alumni --country=NG --limit=300</code></p>
            </form>
        </section>

        <section class="card p-6">
            <h2 class="font-sans text-base font-semibold">Upload a CSV</h2>
            <p class="mt-2 text-sm text-muted">For lists such as fellowship rosters or association members. One person per row.</p>
            <form method="post" action="{{ route('admin.import.csv') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <input type="file" name="file" accept=".csv,text/csv" required class="block w-full text-sm text-body file:mr-3 file:rounded-md file:border-0 file:bg-forest-50 file:px-3 file:py-2 file:text-forest-800">
                <button class="btn-primary">Upload</button>
            </form>
            <p class="mt-4 text-xs text-muted">Header row with any of these columns (only <code>name</code> is required):</p>
            <pre class="mt-2 overflow-x-auto rounded bg-mist p-3 text-xs text-ink">name,role_url,tie_url,tie_country,organization,country,orcid,notes
Ada Example,https://uni.example/people/ada,https://uni.example/ada-cv.pdf,NG,Example University,US,,Fellow 2024</pre>
        </section>
    </div>
</x-admin::layout>
