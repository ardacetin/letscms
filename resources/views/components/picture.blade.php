@props(['image', 'sizes' => '100vw', 'eager' => false])
<img src="{{ $image['src'] }}" srcset="{{ $image['srcset'] }}" sizes="{{ $sizes }}"
     width="{{ $image['width'] }}" height="{{ $image['height'] }}" alt="{{ $image['alt'] }}"
     @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async"
     {{ $attributes->class('media') }}>
