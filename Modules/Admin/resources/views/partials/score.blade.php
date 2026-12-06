<span @class([
    'tag tabular-nums',
    'bg-forest-700 text-white' => $score >= 50,
    'bg-forest-50 text-forest-800 ring-1 ring-forest-100' => $score >= 25 && $score < 50,
    'bg-mist text-muted ring-1 ring-line' => $score < 25,
]) title="Lead score: where to look first, not evidence">{{ $score }}</span>
