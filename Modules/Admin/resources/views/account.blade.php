<x-admin::layout title="My account">
    <h1 class="text-3xl font-semibold">My account</h1>
    <p class="mt-1 text-sm text-muted">You are signed in as <strong class="text-ink">{{ $user->roleLabel() }}</strong>.</p>

    <div class="mt-6 grid max-w-4xl gap-6 lg:grid-cols-2">
        <form method="post" action="{{ route('admin.account.update') }}" class="card space-y-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-sans text-sm font-semibold">Name and email</h2>
            <div><label for="a-name" class="field-label">Name <span class="font-normal normal-case">(recorded as the reviewer on profiles you publish)</span></label><input id="a-name" name="name" value="{{ old('name', $user->name) }}" class="input" required></div>
            <div><label for="a-email" class="field-label">Email <span class="font-normal normal-case">(used to sign in)</span></label><input id="a-email" name="email" type="email" value="{{ old('email', $user->email) }}" class="input" required></div>
            <button class="btn-primary">Save</button>
        </form>

        <form method="post" action="{{ route('admin.account.password') }}" class="card space-y-4 p-5">
            @csrf @method('PUT')
            <h2 class="font-sans text-sm font-semibold">Password</h2>
            <div><label for="a-current" class="field-label">Current password</label><input id="a-current" name="current_password" type="password" autocomplete="current-password" class="input" required></div>
            <div><label for="a-new" class="field-label">New password <span class="font-normal normal-case">(at least 12 characters)</span></label><input id="a-new" name="password" type="password" autocomplete="new-password" minlength="12" class="input" required></div>
            <div><label for="a-confirm" class="field-label">New password again</label><input id="a-confirm" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" class="input" required></div>
            <button class="btn-primary">Change password</button>
            <p class="text-xs text-muted">Signs you out on every other device.</p>
        </form>
    </div>
</x-admin::layout>
