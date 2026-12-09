<?php

namespace Modules\Connect\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Connect\Services\OrcidSignIn;
use Throwable;

class SignInController extends Controller
{
    public function __construct(private OrcidSignIn $orcid) {}

    /** Landing page for researchers. */
    public function start(Request $request): View|RedirectResponse
    {
        if ($this->orcid->configured() && $request->session()->has('connect.orcid')) {
            return redirect()->route('connect.me');
        }

        return view('connect::start', ['configured' => $this->orcid->configured()]);
    }

    public function redirect(Request $request): RedirectResponse
    {
        if (! $this->orcid->configured()) {
            return redirect()->route('connect.start');
        }

        $state = Str::random(40);
        $request->session()->put('connect.state', $state);
        $request->session()->put('connect.next', in_array($request->query('next'), ['form', 'join'], true) ? $request->query('next') : 'dashboard');

        return redirect()->away($this->orcid->authorizeUrl($state));
    }

    public function callback(Request $request): RedirectResponse
    {
        if (! $this->orcid->configured()) {
            return redirect()->route('connect.start');
        }

        $state = $request->session()->pull('connect.state');
        $next = $request->session()->pull('connect.next', 'dashboard');

        if ($request->filled('error') || ! $request->filled('code')) {
            return redirect()->route('connect.start')->with('status', 'Sign-in was cancelled. Nothing was changed.');
        }
        if (! is_string($state) || ! hash_equals($state, (string) $request->query('state'))) {
            return redirect()->route('connect.start')->with('status', 'That sign-in link had expired. Please try again.');
        }

        try {
            $person = $this->orcid->exchange((string) $request->query('code'));
        } catch (Throwable) {
            return redirect()->route('connect.start')->with('status', 'ORCID could not confirm the sign-in. Please try again.');
        }

        $request->session()->regenerate();
        $request->session()->put('connect.orcid', $person['orcid']);
        $request->session()->put('connect.name', $person['name']);
        $request->session()->forget('join.records');

        return match ($next) {
            'form' => redirect()->route('contribute.form', ['kind' => 'add', 'self' => 1]),
            'join' => redirect()->route('join.me'),
            default => redirect()->route('connect.me'),
        };
    }

    public function signOut(Request $request): RedirectResponse
    {
        $request->session()->forget(['connect.orcid', 'connect.name']);
        $request->session()->regenerateToken();

        return redirect()->route('connect.start')->with('status', 'Signed out.');
    }
}
