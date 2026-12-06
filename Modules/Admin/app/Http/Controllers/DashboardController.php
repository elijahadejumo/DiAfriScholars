<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Pipeline\Models\Lead;
use Modules\Pipeline\Models\Suppression;
use Modules\Scholars\Models\Scholar;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin::dashboard', [
            'counts' => [
                'published' => Scholar::published()->count(),
                'open' => Lead::open()->count(),
                'submissions' => Lead::open()->where('source', 'submission')->count(),
                'strong' => Lead::open()->where('score', '>=', 50)->count(),
                'approved' => Lead::where('status', 'approved')->count(),
                'rejected' => Lead::where('status', 'rejected')->count(),
                'suppressed' => Suppression::count(),
            ],
            'bySource' => Lead::open()->selectRaw('source, count(*) as n')->groupBy('source')->pluck('n', 'source'),
            'recentSubmissions' => Lead::open()->where('source', 'submission')->latest()->limit(6)->get(),
            'topLeads' => Lead::open()->where('source', '!=', 'submission')->orderByDesc('score')->limit(6)->get(),
        ]);
    }
}
