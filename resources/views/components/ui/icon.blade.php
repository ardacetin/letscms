@props(['name'])
@php
    $paths = [
        'chevron' => '<path d="m6 9 6 6 6-6"/>',
        'menu' => '<path d="M3 7h18M3 17h18"/>',
        'close' => '<path d="m5 5 14 14M19 5 5 19"/>',
        'search' => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m15.5 15.5 5.5 5.5"/>',
        'previous' => '<path d="M20 12H4m7-7-7 7 7 7"/>',
        'document' => '<path d="M6 2.5h8l5 5v14H6z"/><path d="M14 2.5v5h5M9.5 13h6M9.5 17h6"/>',
        'next' => '<path d="M4 12h16m-7-7 7 7-7 7"/>',
    ];
@endphp
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" {{ $attributes->class(['icon-'.$name, 'size-5 shrink-0', 'rtl:-scale-x-100' => in_array($name, ['previous', 'next'], true)]) }}>{!! $paths[$name] !!}</svg>
