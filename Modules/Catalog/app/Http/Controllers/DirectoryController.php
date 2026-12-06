<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Modules\Catalog\Support\DirectoryStats;
use Modules\Scholars\Models\Scholar;
use Modules\Scholars\Support\Countries;
use Modules\Scholars\Support\Disciplines;

class DirectoryController extends Controller
{
    private const FILTERS = ['q', 'track', 'discipline', 'field', 'country', 'tie', 'studied', 'open_to'];

    public function __construct(private DirectoryStats $stats) {}

    public function index(Request $request): View
    {
        return $this->render($request);
    }

    /** Country page: scholars with a documented tie to an African country. */
    public function country(Request $request, string $code): View
    {
        abort_unless(Countries::isAfrican($code), 404);

        $name = Countries::name($code);

        return $this->render($request, ['tie' => strtoupper($code)], [
            'eyebrow' => 'Country',
            'title' => "Researchers with a tie to {$name}",
            'lede' => "Researchers and scientists based outside Africa whose public record documents a personal tie to {$name}.",
        ]);
    }

    /** Discipline page, e.g. /discipline/economics. */
    public function discipline(Request $request, string $slug): View
    {
        abort_unless(Disciplines::isValid($slug), 404);

        $label = Disciplines::label($slug);

        return $this->render($request, ['discipline' => $slug], [
            'eyebrow' => 'Discipline',
            'title' => $label,
            'lede' => "African researchers and scholars abroad working in {$label}.",
        ]);
    }

    public function field(Request $request, string $slug): View
    {
        $field = collect($this->stats->all()['fields'])->keys()->first(fn ($f) => Str::slug($f) === $slug);
        abort_unless($field, 404);

        return $this->render($request, ['field' => $field], [
            'eyebrow' => 'Field',
            'title' => $field,
            'lede' => "African researchers abroad working in {$field}.",
        ]);
    }

    public function countries(): View
    {
        return view('catalog::countries', ['stats' => $this->stats->all()]);
    }

    public function fields(): View
    {
        return view('catalog::fields', ['stats' => $this->stats->all()]);
    }

    /**
     * @param  array<string, string>  $fixed  filters set by the page itself
     * @param  array<string, string>|null  $heading
     */
    private function render(Request $request, array $fixed = [], ?array $heading = null): View
    {
        $filters = array_merge(
            array_filter($request->only(self::FILTERS), fn ($v) => is_string($v) && $v !== ''),
            $fixed,
        );

        $scholars = Scholar::published()
            ->filter($filters)
            ->orderBy('name')
            ->paginate(config('catalog.per_page'))
            ->withQueryString();

        return view('catalog::directory', [
            'scholars' => $scholars,
            'filters' => $filters,
            'fixed' => array_keys($fixed),
            'stats' => $this->stats->all(),
            'heading' => $heading ?? [
                'eyebrow' => 'Directory',
                'title' => 'Browse the directory',
                'lede' => 'Every entry links to the public evidence for the person’s current role and African tie.',
            ],
        ]);
    }
}
