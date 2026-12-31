{{-- Sonuç sayfasına giden büyüteç. "text" ile yanında yazısı da görünür; show geçerli görünme sınıfıdır. --}}
@props(['site', 'text' => false, 'show' => 'grid'])
@if ($url = $site->searchUrl())
    <a href="{{ $url }}" {{ $attributes->class([$show, 'min-h-11 min-w-11 shrink-0 items-center gap-3 no-underline', 'w-fit text-link font-semibold' => $text, '-mx-2 justify-items-center hover:opacity-70' => ! $text]) }}>
        <x-ui.icon name="search" /><span @class(['sr-only' => ! $text])>{{ __('site.search.label') }}</span>
    </a>
@endif
