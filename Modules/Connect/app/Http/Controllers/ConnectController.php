<?php

namespace Modules\Connect\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Modules\Connect\Models\ConnectProfile;
use Modules\Scholars\Enums\OpenTo;

/** Public: researchers who have said what they are open to. */
class ConnectController extends Controller
{
    private const FILTERS = ['q', 'discipline', 'tie', 'country'];

    public function index(Request $request): View
    {
        ConnectProfile::syncExpired();

        $filters = array_filter($request->only([...self::FILTERS, 'open_to']), fn ($v) => is_string($v) && $v !== '');
        $openTo = OpenTo::tryFrom($filters['open_to'] ?? '');
        $scholarFilters = array_intersect_key($filters, array_flip(self::FILTERS));

        $profiles = ConnectProfile::live()
            ->whereHas('scholar', fn ($q) => $q->published()->filter($scholarFilters))
            ->when($openTo, fn ($q, OpenTo $o) => $q->whereJsonContains('open_to', $o->value))
            ->with('scholar')
            ->latest('renewed_at')
            ->paginate(20)
            ->withQueryString();

        $all = ConnectProfile::live()->whereHas('scholar', fn ($q) => $q->published())->pluck('open_to');

        return view('connect::index', [
            'profiles' => $profiles,
            'filters' => $filters,
            'counts' => collect(OpenTo::cases())->mapWithKeys(fn (OpenTo $o) => [$o->value => $all->filter(fn ($s) => in_array($o->value, $s, true))->count()])->all(),
            'total' => $all->count(),
        ]);
    }
}
