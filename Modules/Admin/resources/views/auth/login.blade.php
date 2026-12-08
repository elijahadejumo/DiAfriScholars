<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Sign in · DiAfriScholars admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-mist px-5">
    <form method="post" action="{{ route('admin.login') }}" class="card w-full max-w-sm p-8">
        @csrf
        <div class="flex items-center gap-2.5">
            @include('catalog::partials.logo-mark', ['class' => 'size-8'])
            <span class="font-serif text-xl font-semibold text-ink">DiAfri<span class="text-forest-700">Scholars</span></span>
        </div>
        <h1 class="mt-6 text-2xl font-semibold">Admin sign in</h1>
        @if (session('status'))<p class="mt-4 rounded-md border border-forest-200 bg-forest-50 px-3 py-2 text-sm text-forest-800" role="status">{{ session('status') }}</p>@endif
        <div class="mt-6 space-y-4">
            <div>
                <label for="email" class="field-label">Email</label>
                <input id="email" name="email" type="email" autocomplete="username" required value="{{ old('email') }}" class="input">
            </div>
            <div>
                <label for="password" class="field-label">Password</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required class="input">
            </div>
            @error('email')<p class="text-sm text-red-700">{{ $message }}</p>@enderror
            <label class="flex items-center gap-2 text-sm text-body"><input type="checkbox" name="remember" class="accent-forest-700"> Keep me signed in</label>
            <button class="btn-primary w-full">Sign in</button>
            <p class="text-xs text-muted">Forgot your password? Ask a super admin for a new sign-in link.</p>
        </div>
    </form>
</body>
</html>
