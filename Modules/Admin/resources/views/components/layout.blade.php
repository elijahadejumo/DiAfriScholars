@props(['title' => 'Admin'])

@php
    $open = \Modules\Pipeline\Models\Lead::open()->count();
    $nav = [
        ['Dashboard', route('admin.dashboard'), 'admin.dashboard', null],
        ['Review queue', route('admin.leads.index'), 'admin.leads.*', $open],
        ['Scholars', route('admin.scholars.index'), 'admin.scholars.*', null],
        ['Import', route('admin.import.index'), 'admin.import.*', null],
        ...(Route::has('admin.connect.index') ? [['Connect', route('admin.connect.index'), 'admin.connect.*', null]] : []),
        ['Suppression list', route('admin.suppressions.index'), 'admin.suppressions.*', null],
    ];
    $superNav = auth()->user()->can('manage-admins') ? [
        ['Team', route('admin.team.index'), 'admin.team.*', null],
        ['Activity', route('admin.activity.index'), 'admin.activity.*', null],
    ] : [];
@endphp

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · DiAfriScholars admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-mist">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside class="border-b border-line bg-white lg:sticky lg:top-0 lg:h-screen lg:w-64 lg:shrink-0 lg:border-r lg:border-b-0">
            <div class="flex items-center justify-between gap-3 px-5 py-4 lg:block">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5">
                    @include('catalog::partials.logo-mark', ['class' => 'size-7'])
                    <span class="font-serif text-lg font-semibold text-ink">Admin</span>
                </a>
                <a href="{{ route('home') }}" class="text-xs text-muted hover:text-forest-700 lg:mt-1 lg:block">View the site →</a>
            </div>
            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 lg:block lg:space-y-1 lg:pb-0" aria-label="Admin">
                @foreach ($nav as [$label, $href, $pattern, $badge])
                    <a href="{{ $href }}" @class([
                        'flex shrink-0 items-center justify-between gap-3 rounded-md px-3 py-2 text-sm font-medium',
                        'bg-forest-50 text-forest-800' => request()->routeIs($pattern),
                        'text-body hover:bg-mist hover:text-ink' => ! request()->routeIs($pattern),
                    ])>
                        {{ $label }}
                        @if ($badge)<span class="rounded-full bg-forest-700 px-2 py-0.5 text-xs text-white tabular-nums">{{ number_format($badge) }}</span>@endif
                    </a>
                @endforeach
                @if ($superNav)
                    <p class="hidden px-3 pt-4 pb-1 text-[11px] font-semibold tracking-wider text-muted uppercase lg:block">Super admin</p>
                    @foreach ($superNav as [$label, $href, $pattern])
                        <a href="{{ $href }}" @class([
                            'flex shrink-0 items-center rounded-md px-3 py-2 text-sm font-medium',
                            'bg-forest-50 text-forest-800' => request()->routeIs($pattern),
                            'text-body hover:bg-mist hover:text-ink' => ! request()->routeIs($pattern),
                        ])>{{ $label }}</a>
                    @endforeach
                @endif
            </nav>
            <form method="post" action="{{ route('admin.logout') }}" class="flex items-center gap-3 border-t border-line px-5 py-3 lg:mt-6 lg:block lg:border-t-0 lg:py-0">
                @csrf
                <p class="text-xs text-muted">Signed in as {{ auth()->user()->name }} <span class="text-forest-700">· {{ auth()->user()->roleLabel() }}</span></p>
                <span class="flex gap-3 lg:mt-1">
                    <a href="{{ route('admin.account.edit') }}" @class(['text-xs font-medium hover:text-ocean-700', 'text-forest-800' => request()->routeIs('admin.account.*'), 'text-ocean-600' => ! request()->routeIs('admin.account.*')])>My account</a>
                    <button class="text-xs font-medium text-ocean-600 hover:text-ocean-700">Sign out</button>
                </span>
            </form>
        </aside>

        <main class="min-w-0 flex-1 px-5 py-8 sm:px-8">
            @if (session('status'))
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-md border border-forest-200 bg-forest-50 px-4 py-3 text-sm text-forest-800" role="status">
                    <span>{{ session('status') }}</span>
                    @if (session('status_link'))<a href="{{ session('status_link') }}" class="font-medium underline underline-offset-4" target="_blank">View profile</a>@endif
                </div>
            @endif
            @if ($errors->any())
                <div class="mb-6 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                    <p class="font-semibold">Please fix the following:</p>
                    <ul class="mt-1 list-disc pl-5">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</body>
</html>
