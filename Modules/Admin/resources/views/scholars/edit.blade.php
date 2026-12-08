<x-admin::layout :title="'Edit: '.$scholar->name">
    <a href="{{ route('admin.scholars.index') }}" class="text-sm text-muted hover:text-forest-700">← Scholars</a>
    <div class="mt-2 flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-3xl font-semibold">{{ $scholar->name }}</h1>
        <a href="{{ route('scholars.show', $scholar) }}" target="_blank" class="btn-secondary">View profile</a>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-12">
        <form method="post" action="{{ route('admin.scholars.update', $scholar) }}" enctype="multipart/form-data" class="xl:col-span-8">
            @csrf @method('PUT')
            @include('admin::partials.record-form', ['record' => $record, 'scholarPhotoPath' => $scholar->photo_path, 'staffSearch' => $staffSearch, 'photoFile' => true])
            <div class="sticky bottom-0 mt-6 flex items-center gap-3 border-t border-line bg-mist/95 py-4 backdrop-blur">
                <button class="btn-primary px-6">Save changes</button>
                <p class="text-xs text-muted">Saving marks the record as verified today.</p>
            </div>
        </form>
        <aside class="xl:col-span-4">
            <form method="post" action="{{ route('admin.scholars.destroy', $scholar) }}" id="remove" class="card space-y-3 border-red-200 p-5 xl:sticky xl:top-6" onsubmit="return confirm('Delete this profile and suppress the person permanently?')">
                @csrf @method('DELETE')
                <h2 class="font-sans text-sm font-semibold text-red-800">Remove profile</h2>
                <p class="text-sm text-muted">Deletes the profile and adds the person to the suppression list, so no import or submission adds them again.</p>
                <label for="reason" class="field-label">Reason</label>
                <input id="reason" name="reason" class="input" required placeholder="e.g. Removal requested by the scholar">
                <button class="btn w-full bg-red-700 text-white hover:bg-red-800">Remove and suppress</button>
            </form>
        </aside>
    </div>
</x-admin::layout>
