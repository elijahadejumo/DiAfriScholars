<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The admin team, managed by super admins only. Nobody can change, disable or
 * delete their own account here, so there is always a super admin left.
 */
class TeamController extends Controller
{
    public function index(): View
    {
        return view('admin::team.index', [
            'users' => User::query()->orderByRaw('disabled_at is not null')->orderByDesc('role')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])],
        ]);

        $user = new User(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => Str::random(64)]);
        $user->role = $data['role'];
        $user->save();

        return $this->withLink($user, "Added {$user->name} as {$user->roleLabel()}.");
    }

    public function role(Request $request, User $user): RedirectResponse
    {
        $this->notSelf($request, $user);
        $data = $request->validate(['role' => ['required', Rule::in([User::ROLE_ADMIN, User::ROLE_SUPER_ADMIN])]]);
        $user->forceFill(['role' => $data['role']])->save();

        return back()->with('status', "{$user->name} is now {$user->roleLabel()}.");
    }

    /** A fresh sign-in link: the way to reset a forgotten password. */
    public function link(Request $request, User $user): RedirectResponse
    {
        $this->notSelf($request, $user);
        abort_if($user->isDisabled(), 422, 'Enable the account first.');

        return $this->withLink($user, "Made a new sign-in link for {$user->name}.");
    }

    public function disable(Request $request, User $user): RedirectResponse
    {
        $this->notSelf($request, $user);
        $user->forceFill(['disabled_at' => now()])->setRememberToken(Str::random(60));
        $user->save();
        $this->signOutEverywhere($user);

        return back()->with('status', "Disabled {$user->name}. They are signed out and cannot sign in.");
    }

    public function enable(Request $request, User $user): RedirectResponse
    {
        $this->notSelf($request, $user);
        $user->forceFill(['disabled_at' => null])->save();

        return back()->with('status', "Enabled {$user->name}.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->notSelf($request, $user);
        $name = $user->name;
        $this->signOutEverywhere($user);
        Password::broker()->deleteToken($user);
        $user->delete();

        return redirect()->route('admin.team.index')->with('status', "Deleted the admin account of {$name}.");
    }

    private function notSelf(Request $request, User $user): void
    {
        abort_if($request->user()->is($user), 403, 'You cannot change your own account here. Use My account.');
    }

    private function withLink(User $user, string $message): RedirectResponse
    {
        $token = Password::broker()->createToken($user);

        return redirect()->route('admin.team.index')
            ->with('status', $message)
            ->with('invite', [
                'name' => $user->name,
                'url' => route('admin.password.edit', ['token' => $token, 'email' => $user->email]),
            ]);
    }

    private function signOutEverywhere(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }
}
