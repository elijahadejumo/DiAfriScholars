<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Support\DirectoryStats;
use Modules\Features\Models\Feature;
use Modules\Scholars\Models\Scholar;

class HomeController extends Controller
{
    public function __invoke(DirectoryStats $stats): View
    {
        $feature = Feature::current();

        return view('catalog::home', [
            'stats' => $stats->all(),
            'feature' => $feature,
            'pastFeatures' => Feature::publishable()
                ->when($feature, fn ($q) => $q->whereKeyNot($feature->id))
                ->where('month', '<=', now()->format('Y-m'))
                ->orderByDesc('month')
                ->with('scholar')
                ->limit(3)
                ->get(),
            'recent' => Scholar::published()->latest('last_verified')->latest('id')->limit(8)->get(),
        ]);
    }
}
