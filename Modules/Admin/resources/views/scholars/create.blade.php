<x-admin::layout title="Add researcher">
    <a href="{{ route('admin.scholars.index') }}" class="text-sm text-muted hover:text-forest-700">← Scholars</a>
    <h1 class="mt-2 text-3xl font-semibold">Add a researcher</h1>
    <p class="mt-1 max-w-2xl text-sm text-muted">Publishes straight to the directory. The same rules apply as in the review queue: a public source for the current role outside Africa, and one for the African tie.</p>

    <div class="mt-6 grid gap-6 xl:grid-cols-12">
        <form method="post" action="{{ route('admin.scholars.store') }}" enctype="multipart/form-data" class="xl:col-span-8">
            @csrf
            @include('admin::partials.record-form', ['record' => $record, 'photoFile' => true])
            <div class="sticky bottom-0 mt-6 flex items-center gap-3 border-t border-line bg-mist/95 py-4 backdrop-blur">
                <button class="btn-primary px-6">Publish researcher</button>
                <p class="text-xs text-muted">Checked against the directory and the suppression list first.</p>
            </div>
        </form>
        <aside class="space-y-4 xl:col-span-4">
            <div class="card p-5 text-sm text-body">
                <h2 class="font-sans text-sm font-semibold text-ink">Faster ways in</h2>
                <ul class="mt-2 list-disc space-y-1.5 pl-5">
                    <li>Prefer automatic checks first? Use <a href="{{ route('contribute.form') }}" target="_blank" class="text-ocean-600 underline underline-offset-2">the public form</a>: it suggests matches from OpenAlex as you type, and the submission lands in the review queue.</li>
                    <li>Several people at once? Use <a href="{{ route('admin.import.index') }}" class="text-ocean-600 underline underline-offset-2">Import</a>.</li>
                </ul>
            </div>
        </aside>
    </div>
</x-admin::layout>
