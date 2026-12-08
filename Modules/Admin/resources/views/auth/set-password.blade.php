<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Set your password · DiAfriScholars admin</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-mist px-5">
    <form method="post" action="{{ route('admin.password.update') }}" class="card w-full max-w-sm p-8">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="flex items-center gap-2.5">
            @include('catalog::partials.logo-mark', ['class' => 'size-8'])
            <span class="font-serif text-xl font-semibold text-ink">DiAfri<span class="text-forest-700">Scholars</span></span>
        </div>
        <h1 class="mt-6 text-2xl font-semibold">Set your password</h1>
        <p class="mt-1 text-sm text-muted">Choose a password for your admin account. This link works once.</p>
        <div class="mt-6 space-y-4">
            <div>
                <label for="email" class="field-label">Email</label>
                <input id="email" name="email" type="email" autocomplete="username" required value="{{ old('email', $email) }}" class="input">
            </div>
            <div>
                <label for="password" class="field-label">New password <span class="font-normal normal-case">(at least 12 characters)</span></label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="12" required class="input">
            </div>
            <div>
                <label for="password_confirmation" class="field-label">New password again</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" required class="input">
            </div>
            @if ($errors->any())<p class="text-sm text-red-700">{{ $errors->first() }}</p>@endif
            <button class="btn-primary w-full">Save password</button>
        </div>
    </form>
</body>
</html>
