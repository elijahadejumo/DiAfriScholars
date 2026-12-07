{{-- "For researchers" panel on the public Connect page: the way in to sign-in. --}}
@php
    $open = app(\Modules\Connect\Services\OrcidSignIn::class)->configured();
    $signedIn = $open && session()->has('connect.orcid');
@endphp

<section class="card flex flex-col gap-4 border-forest-200 bg-forest-50 p-6 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="for-researchers">
    <div>
        <p class="eyebrow">For researchers</p>
        <h2 id="for-researchers" class="mt-2 font-sans text-base font-semibold text-ink">Are you in the directory? Say what you are open to.</h2>
        <p class="mt-1 text-sm text-body">Sign in with ORCID, tick what applies, and it shows on your profile straight away. Switch it off or delete it whenever you like.</p>
    </div>
    <div class="flex shrink-0 flex-wrap items-center gap-3">
        @if ($signedIn)
            <a href="{{ route('connect.me') }}" class="btn-primary px-6 py-3">Your Connect settings</a>
        @elseif ($open)
            @include('connect::partials.orcid-button')
        @else
            <span class="tag bg-ocean-50 text-ocean-700">Sign-in opening soon</span>
        @endif
        <a href="{{ route('connect.start') }}" class="text-sm font-medium text-ocean-600 hover:text-ocean-700">How it works →</a>
    </div>
</section>
