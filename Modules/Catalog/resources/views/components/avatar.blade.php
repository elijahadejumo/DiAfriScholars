@props(['scholar', 'size' => 'md'])

{{--
    A neutral avatar underneath, the photo on top. Photos are optional: either
    an approved upload stored here, or a link that loads from its original
    site without a Referer header. If a photo fails to load it removes itself
    and the avatar shows.
--}}
@php
    $box = match ($size) {
        'sm' => 'size-10',
        'lg' => 'size-20',
        'xl' => 'size-28 sm:size-32',
        default => 'size-14',
    };

    // A soft tint chosen from the name, so lists are not a wall of identical circles.
    [$bg, $fg] = [
        ['bg-forest-50', 'text-forest-300'],
        ['bg-ocean-50', 'text-ocean-500/45'],
        ['bg-forest-100', 'text-forest-500/50'],
        ['bg-mist', 'text-forest-300'],
    ][crc32($scholar->name) % 4];
@endphp

<span {{ $attributes->class(["relative inline-block shrink-0 overflow-hidden rounded-full ring-1 ring-line {$box} {$bg}"]) }}>
    <svg class="absolute inset-0 size-full {{ $fg }}" viewBox="0 0 64 64" fill="currentColor" aria-hidden="true">
        <circle cx="32" cy="25" r="12"/>
        <path d="M8 60c2.5-12.5 12.6-20 24-20s21.5 7.5 24 20v4H8z"/>
    </svg>
    @if ($scholar->photo)
        <img src="{{ $scholar->photo }}" alt="" loading="lazy" decoding="async" referrerpolicy="no-referrer"
             class="absolute inset-0 size-full object-cover object-top {{ $bg }}" onerror="this.remove()">
    @endif
</span>
