<x-catalog::layouts.app title="Thank you">
    <section class="container-page flex min-h-[60vh] items-center py-16">
        <div class="mx-auto max-w-xl text-center">
            <span class="mx-auto flex size-14 items-center justify-center rounded-full bg-forest-50 text-forest-700 ring-1 ring-forest-100">
                <svg class="size-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </span>
            <h1 class="mt-6 text-3xl font-semibold sm:text-4xl">Thank you. Your submission was received.</h1>
            <p class="mt-4 text-lg leading-relaxed text-body">
                @if ($kind === 'remove')
                    A maintainer will handle the removal request privately. Removed profiles are never added back.
                @elseif ($kind === 'update')
                    A maintainer will check the correction against public sources and update the profile.
                @else
                    We will check the links you gave, and a maintainer will review the details before the profile goes live.
                @endif
            </p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('contribute.form') }}" class="btn-primary">Suggest another scholar</a>
                <a href="{{ route('scholars.index') }}" class="btn-secondary">Browse the directory</a>
            </div>
        </div>
    </section>
</x-catalog::layouts.app>
