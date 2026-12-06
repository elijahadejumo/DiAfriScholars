<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Pipeline\Models\Suppression;

class SuppressionController extends Controller
{
    public function index(): View
    {
        return view('admin::suppressions', ['suppressions' => Suppression::latest()->paginate(50)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'required_without_all:orcid,openalex', 'string', 'max:160'],
            'organization' => ['nullable', 'required_with:name', 'string', 'max:200'],
            'orcid' => ['nullable', 'regex:/^\d{4}-\d{4}-\d{4}-\d{3}[\dX]$/'],
            'openalex' => ['nullable', 'regex:/^A\d{4,12}$/'],
            'reason' => ['nullable', 'string', 'max:300'],
        ]);
        Suppression::create($data);

        return back()->with('status', 'Added to the suppression list.');
    }

    public function destroy(Suppression $suppression): RedirectResponse
    {
        $suppression->delete();

        return back()->with('status', 'Removed from the suppression list.');
    }
}
