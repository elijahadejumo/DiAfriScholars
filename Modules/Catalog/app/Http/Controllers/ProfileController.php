<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Features\Models\Feature;
use Modules\Scholars\Models\Scholar;

class ProfileController extends Controller
{
    public function __invoke(Scholar $scholar): View
    {
        abort_unless($scholar->status === 'published', 404);

        return view('catalog::profile', [
            'scholar' => $scholar,
            'features' => Feature::publishable()->where('scholar_id', $scholar->id)->orderByDesc('month')->get(),
        ]);
    }
}
