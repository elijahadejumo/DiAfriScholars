<x-admin::layout title="Team">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-3xl font-semibold">Team</h1>
            <p class="mt-1 max-w-2xl text-sm text-muted">Everyone who can sign in to admin. <strong class="text-ink">Admins</strong> review, add, edit and remove researchers. <strong class="text-ink">Super admins</strong> can also manage this team and read the activity log.</p>
        </div>
    </div>

    @if ($invite = session('invite'))
        <div class="card mt-6 border-forest-200 bg-forest-50 p-5">
            <h2 class="font-sans text-sm font-semibold text-forest-800">Send this sign-in link to {{ $invite['name'] }}</h2>
            <p class="mt-1 text-sm text-body">They open it, choose a password, then sign in. It works once and expires in 48 hours. It is shown only now, so copy it before leaving this page.</p>
            <div class="mt-3 flex gap-2">
                <input id="invite-url" readonly value="{{ $invite['url'] }}" class="input font-mono text-xs" onfocus="this.select()" aria-label="Sign-in link">
                <button type="button" class="btn-primary shrink-0" onclick="navigator.clipboard.writeText(document.getElementById('invite-url').value).then(() => this.textContent = 'Copied')">Copy link</button>
            </div>
        </div>
    @endif

    <div class="mt-6 grid gap-6 xl:grid-cols-12">
        <div class="card overflow-x-auto xl:col-span-8">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b border-line bg-mist text-xs font-semibold tracking-wide text-muted uppercase">
                    <tr><th class="px-4 py-3">Person</th><th class="px-4 py-3">Role</th><th class="px-4 py-3">Last sign-in</th><th class="px-4 py-3"></th></tr>
                </thead>
                <tbody class="divide-y divide-line bg-white">
                    @foreach ($users as $u)
                        @php $self = auth()->user()->is($u); @endphp
                        <tr @class(['opacity-60' => $u->isDisabled()])>
                            <td class="px-4 py-3">
                                <span class="font-medium text-ink">{{ $u->name }}</span>
                                @if ($self)<span class="ml-1 text-xs text-muted">(you)</span>@endif
                                <span class="block text-xs text-muted">{{ $u->email }}</span>
                            </td>
                            <td class="px-4 py-3">
                                @if ($u->isDisabled())
                                    <span class="rounded-full bg-red-50 px-2 py-0.5 text-xs font-medium text-red-800">Disabled</span>
                                @elseif ($self)
                                    <span class="rounded-full bg-forest-50 px-2 py-0.5 text-xs font-medium text-forest-800">{{ $u->roleLabel() }}</span>
                                @else
                                    <form method="post" action="{{ route('admin.team.role', $u) }}" class="flex items-center gap-1.5">
                                        @csrf @method('PUT')
                                        <select name="role" class="input w-auto py-1 text-xs" aria-label="Role of {{ $u->name }}" onchange="this.form.submit()">
                                            <option value="admin" @selected(! $u->isSuperAdmin())>Admin</option>
                                            <option value="super_admin" @selected($u->isSuperAdmin())>Super admin</option>
                                        </select>
                                        <noscript><button class="btn-secondary py-1 text-xs">Save</button></noscript>
                                    </form>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-muted">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if ($self)
                                    <a href="{{ route('admin.account.edit') }}" class="text-xs text-ocean-600">My account →</a>
                                @else
                                    <div class="flex justify-end gap-1">
                                        @unless ($u->isDisabled())
                                            <form method="post" action="{{ route('admin.team.link', $u) }}">@csrf<button class="rounded-md px-2.5 py-1.5 text-xs font-medium text-ocean-600 hover:bg-ocean-50" title="Make a new link for them to set a password, e.g. if they forgot it">New sign-in link</button></form>
                                            <form method="post" action="{{ route('admin.team.disable', $u) }}" onsubmit="return confirm(@js('Disable '.$u->name.'? They are signed out at once and cannot sign in until enabled again.'))">@csrf<button class="rounded-md px-2.5 py-1.5 text-xs font-medium text-body hover:bg-mist">Disable</button></form>
                                        @else
                                            <form method="post" action="{{ route('admin.team.enable', $u) }}">@csrf<button class="rounded-md px-2.5 py-1.5 text-xs font-medium text-forest-700 hover:bg-forest-50">Enable</button></form>
                                        @endunless
                                        <form method="post" action="{{ route('admin.team.destroy', $u) }}" onsubmit="return confirm(@js('Delete the admin account of '.$u->name.'? Their past actions stay in the activity log.'))">@csrf @method('DELETE')<button class="rounded-md px-2.5 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50">Delete</button></form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <aside class="xl:col-span-4">
            <form method="post" action="{{ route('admin.team.store') }}" class="card space-y-4 p-5">
                @csrf
                <h2 class="font-sans text-sm font-semibold">Add an admin</h2>
                <div><label for="t-name" class="field-label">Name</label><input id="t-name" name="name" value="{{ old('name') }}" class="input" required></div>
                <div><label for="t-email" class="field-label">Email</label><input id="t-email" name="email" type="email" value="{{ old('email') }}" class="input" required></div>
                <div>
                    <label for="t-role" class="field-label">Role</label>
                    <select id="t-role" name="role" class="input">
                        <option value="admin" @selected(old('role', 'admin') === 'admin')>Admin</option>
                        <option value="super_admin" @selected(old('role') === 'super_admin')>Super admin</option>
                    </select>
                </div>
                <button class="btn-primary w-full">Add and make a sign-in link</button>
                <p class="text-xs text-muted">No email is sent. You get a link to pass on yourself, for example by email or WhatsApp.</p>
            </form>
        </aside>
    </div>
</x-admin::layout>
