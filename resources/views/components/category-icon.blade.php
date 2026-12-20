@props(['slug'])
@php
    // Ikon dipilih dari kata kunci di slug (sub-kategori lebih spesifik dulu); kategori lain memakai ikon label.
    $icon = match (collect(['pashmina', 'segi-empat', 'khimar', 'bergo', 'instan', 'hijab', 'gamis', 'dress', 'tunik', 'outer', 'rok', 'aksesoris'])->first(fn ($k) => str_contains($slug, $k))) {
        'pashmina' => 'pashmina',
        'segi-empat' => 'segi-empat',
        'khimar', 'bergo', 'instan', 'hijab' => 'hijab',
        'gamis', 'dress' => 'dress',
        'tunik' => 'tunik',
        'outer' => 'outer',
        'rok' => 'rok',
        'aksesoris' => 'aksesoris',
        default => 'tag',
    };
@endphp
<svg data-icon="{{ $icon }}" {{ $attributes->merge(['class' => 'fill-none stroke-current']) }} viewBox="0 0 24 24" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($icon)
        @case('pashmina')
            <path d="M8 3h8v6l-4 3-4-3Z"/><path d="M8 9v11M11 12v8M13 12v8M16 9v11"/><path d="M8 20h3M13 20h3"/>
            @break
        @case('segi-empat')
            <path d="M12 3l9 9-9 9-9-9Z"/><path d="M3 12h18"/><path d="m7.5 12 4.5 4.5 4.5-4.5"/>
            @break
        @case('hijab')
            <path d="M12 3C8.4 3 6 5.8 6 9.4c0 2.2.9 4 2.2 5.2L4 21h16l-4.2-6.4C17.1 13.4 18 11.6 18 9.4 18 5.8 15.6 3 12 3Z"/><path d="M9.6 10.2c0-1.5 1-2.7 2.4-2.7s2.4 1.2 2.4 2.7-1 2.9-2.4 2.9-2.4-1.4-2.4-2.9Z"/>
            @break
        @case('dress')
            <path d="M9 3h6l-.8 3.2L16 9l2.5 12h-13L8 9l1.8-2.8Z"/><path d="M8 9h8"/>
            @break
        @case('tunik')
            <path d="M9 3 4.5 5.5 6 10l2-.7V20h8V9.3l2 .7 1.5-4.5L15 3c0 1.6-1.3 2.8-3 2.8S9 4.6 9 3Z"/>
            @break
        @case('outer')
            <path d="M9 3 4.5 5.5 5 21h5V8Z"/><path d="M15 3l4.5 2.5L19 21h-5V8Z"/>
            @break
        @case('rok')
            <path d="M8 4h8l3 16H5Z"/><path d="M8 7h8"/>
            @break
        @case('aksesoris')
            <circle cx="12" cy="14" r="6"/><circle cx="12" cy="14" r="2.5"/><path d="m10 4 2 2 2-2"/>
            @break
        @default
            <path d="M3 12V4h8l10 10-7 7Z"/><circle cx="7.5" cy="7.5" r="1"/>
    @endswitch
</svg>
