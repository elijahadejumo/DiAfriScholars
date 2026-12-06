<?php

namespace Modules\Connect\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Connect\Models\ConnectProfile;

/** Maintainers can only hide an entry on misuse; they never set what someone is open to. */
class AdminController extends Controller
{
    public function index(): View
    {
        return view('connect::admin.index', [
            'profiles' => ConnectProfile::with('scholar')->latest('updated_at')->paginate(50),
        ]);
    }

    public function hide(Request $request, ConnectProfile $profile): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $profile->update(['hidden_at' => now(), 'hidden_reason' => $data['reason']]);

        return back()->with('status', "Hidden: {$profile->scholar->name}.");
    }

    public function unhide(ConnectProfile $profile): RedirectResponse
    {
        $profile->update(['hidden_at' => null, 'hidden_reason' => null]);

        return back()->with('status', "Shown again: {$profile->scholar->name}.");
    }
}
