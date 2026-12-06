<?php

namespace Modules\Features\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Features\Models\Feature;

class FeaturedController extends Controller
{
    public function index(): View
    {
        $features = Feature::publishable()
            ->where('month', '<=', now()->format('Y-m'))
            ->orderByDesc('month')
            ->with('scholar')
            ->get();

        return view('features::index', [
            'current' => $features->first(),
            'archive' => $features->slice(1),
        ]);
    }

    public function show(string $month): View
    {
        $feature = Feature::publishable()
            ->where('month', $month)
            ->where('month', '<=', now()->format('Y-m'))
            ->with('scholar')
            ->firstOrFail();

        return view('features::show', ['feature' => $feature]);
    }
}
