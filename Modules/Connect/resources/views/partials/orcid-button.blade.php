{{-- The "Sign in with ORCID" button. Pass $class to adjust size. --}}
<a href="{{ route('connect.sign-in') }}" class="btn-primary gap-2 {{ $class ?? 'px-6 py-3' }}">
    <svg class="size-5" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="12" fill="#A6CE39"/><path fill="#fff" d="M8.3 17.3H6.8V7.2h1.5v10.1zm2.2 0V7.2h4c3.8 0 5.5 2.7 5.5 5.1 0 2.6-2.1 5.1-5.5 5.1h-4zm1.5-1.4h2.4c3.4 0 4.2-2.6 4.2-3.7 0-1.8-1.1-3.7-4.2-3.7H12v7.4zM8.5 5.1c0 .5-.4 1-1 1s-1-.4-1-1 .4-1 1-1 1 .5 1 1z"/></svg>
    Sign in with ORCID
</a>
