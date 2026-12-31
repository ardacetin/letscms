@php
    $paths = [
        'kisi' => '<circle cx="12" cy="4.5" r="1.8"/><path d="M4.5 8.5c5 1.6 10 1.6 15 0M12 10v4.5m0 0-3.2 6M12 14.5l3.2 6"/>',
        'goz' => '<path d="M2.5 12S6 5.8 12 5.8 21.5 12 21.5 12 18 18.2 12 18.2 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'konusma' => '<path d="M4 5h16v11h-8l-5 4v-4H4z"/>',
        'telefon' => '<path d="M5 4h4l1.6 4.4-2.2 1.7a12 12 0 0 0 5.5 5.5l1.7-2.2L20 15v4c0 .6-.4 1-1 1A15 15 0 0 1 4 5c0-.6.4-1 1-1Z"/>',
        'zarf' => '<path d="M3 5.5h18v13H3zM3.5 6l8.5 7 8.5-7"/>',
        'yukari' => '<path d="M12 20V4m-7 7 7-7 7 7"/>',
        'megafon' => '<path d="M4 9.5v5h3.5L17 19V5L7.5 9.5zM20 9.5v5M8 14.5 9.5 20H12"/>',
        'bilgi' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5.5M12 7.5v.2"/>',
        'kapat' => '<path d="m5 5 14 14M19 5 5 19"/>',
        'araclar' => '<path d="M4 7h9m5 0h2M4 17h2m5 0h9"/><circle cx="15.5" cy="7" r="2.3"/><circle cx="8.5" cy="17" r="2.3"/>',
    ];
@endphp
@if (isset($paths[$name]))<svg class="tool-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths[$name] !!}</svg>@endif
