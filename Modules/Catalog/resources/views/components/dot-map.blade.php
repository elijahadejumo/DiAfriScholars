@props([
    'region' => 'world',
    'primary' => [],     // code => weight, drawn in green (African ties)
    'secondary' => [],   // code => weight, drawn in blue (where people work)
    'flows' => [],       // "NG>US" => weight, drawn as arcs
    'label' => 'Map',
    'maxFlows' => 40,
])

@php
    use Modules\Catalog\Support\DotMap;

    $map = DotMap::region($region);
    $primary = array_change_key_case($primary, CASE_UPPER);
    $secondary = array_diff_key(array_change_key_case($secondary, CASE_UPPER), $primary);
    $pMax = max($primary ?: [1]);
    $sMax = max($secondary ?: [1]);
    $rest = array_diff_key($map['countries'], $primary, $secondary);
    // On the Africa map, land outside Africa is only faint context.
    $context = $region === 'africa' ? array_diff_key($rest, array_flip(\Modules\Scholars\Support\Countries::AFRICA)) : [];
    $base = implode('', array_diff_key($rest, $context));
    $tone = fn ($w, $max) => round(0.45 + 0.55 * ($w / $max), 2);

    arsort($flows);
    $flows = array_slice($flows, 0, $maxFlows, true);
    $fMax = max($flows ?: [1]);
@endphp

<svg viewBox="-1 -1 {{ $map['width'] + 2 }} {{ $map['height'] + 2 }}" role="img" aria-label="{{ $label }}"
     {{ $attributes->class(['dot-map block h-auto w-full']) }}>
    <g fill="none" stroke-linecap="round" stroke-width="0.62">
        @if ($context)
            <path d="{{ implode('', $context) }}" stroke="#eef2f0" />
        @endif
        <path d="{{ $base }}" stroke="#dde5e0" />
        @foreach ($secondary as $code => $w)
            @isset($map['countries'][$code])
                <path d="{{ $map['countries'][$code] }}" stroke="var(--color-ocean-500)" stroke-opacity="{{ $tone($w, $sMax) }}"><title>{{ \Modules\Scholars\Support\Countries::name($code) }}: {{ $w }}</title></path>
            @endisset
        @endforeach
        @foreach ($primary as $code => $w)
            @isset($map['countries'][$code])
                <path d="{{ $map['countries'][$code] }}" stroke="var(--color-forest-600)" stroke-opacity="{{ $tone($w, $pMax) }}"><title>{{ \Modules\Scholars\Support\Countries::name($code) }}: {{ $w }}</title></path>
            @endisset
        @endforeach
    </g>

    @if ($flows)
        <g fill="none" stroke-linecap="round">
            @foreach ($flows as $pair => $w)
                @php([$from, $to] = explode('>', $pair))
                @if (isset($map['labels'][$from], $map['labels'][$to]))
                    <path class="dot-map-flow" pathLength="1" d="{{ DotMap::arc($map['labels'][$from], $map['labels'][$to]) }}"
                          stroke="var(--color-forest-700)" stroke-opacity="{{ round(0.35 + 0.5 * $w / $fMax, 2) }}"
                          stroke-width="{{ round(0.28 + 0.32 * $w / $fMax, 2) }}" style="animation-delay: {{ $loop->index * 90 }}ms" />
                @endif
            @endforeach
            @foreach (collect(array_keys($flows))->map(fn ($p) => explode('>', $p)[1])->unique() as $to)
                @isset($map['labels'][$to])
                    <circle cx="{{ $map['labels'][$to][0] }}" cy="{{ $map['labels'][$to][1] }}" r="0.85" fill="#fff" stroke="var(--color-ocean-600)" stroke-width="0.45" />
                @endisset
            @endforeach
        </g>
    @endif
</svg>
