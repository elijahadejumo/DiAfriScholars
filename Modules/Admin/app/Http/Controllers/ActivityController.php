<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Admin\Models\Activity;

/** Who changed what, newest first. Super admins only. */
class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('admin::activity', [
            'entries' => Activity::query()
                ->when($request->integer('user'), fn ($q, $id) => $q->where('user_id', $id))
                ->latest('created_at')->latest('id')
                ->paginate(50)->withQueryString(),
            'users' => User::orderBy('name')->get(['id', 'name']),
        ]);
    }
}
