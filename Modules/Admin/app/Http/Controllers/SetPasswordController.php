<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\Admin\Models\Activity;

/** Where a sign-up or new-password link from a super admin lands. Each link works once. */
class SetPasswordController extends Controller
{
    public function edit(Request $request, string $token): View
    {
        return view('admin::auth.set-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $user = User::where('email', $data['email'])->first();
        if ($user?->isDisabled()) {
            return back()->withErrors(['email' => 'This account has been disabled.']);
        }

        $status = Password::broker()->reset($data, function (User $user, string $password): void {
            $user->forceFill(['password' => $password])->setRememberToken(Str::random(60));
            $user->save();
            Activity::record($user, 'admin.password.update', 'Set a new password from a sign-in link.');
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This link has expired or was already used. Ask a super admin for a new one.']);
        }

        return redirect()->route('login')->with('status', 'Password saved. Sign in with your email and new password.');
    }
}
