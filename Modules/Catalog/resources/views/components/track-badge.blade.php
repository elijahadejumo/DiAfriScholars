@props(['track'])

<span {{ $attributes->class([
    'tag whitespace-nowrap',
    match ($track) {
        \Modules\Scholars\Enums\Track::Faculty => 'bg-forest-50 text-forest-800 ring-1 ring-forest-100',
        \Modules\Scholars\Enums\Track::ResearchScientist => 'bg-ocean-50 text-ocean-700 ring-1 ring-ocean-100',
        \Modules\Scholars\Enums\Track::IndustryResearch => 'bg-mist text-ink ring-1 ring-line',
        \Modules\Scholars\Enums\Track::Postdoc => 'bg-white text-forest-700 ring-1 ring-forest-200',
        \Modules\Scholars\Enums\Track::Doctoral => 'bg-white text-ocean-600 ring-1 ring-ocean-100',
        \Modules\Scholars\Enums\Track::Legacy => 'bg-white text-muted italic ring-1 ring-line',
    },
]) }}>{{ $track->singular() }}</span>
