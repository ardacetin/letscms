{{-- Yalnızca bu içeriğin yayında olan dilleri listelenir. --}}
@props(['site'])
@if ($site->languages)
    <nav aria-label="{{ __('site.language') }}" {{ $attributes->class('flex gap-4') }}>
        @foreach ($site->languages as $language)
            <a href="{{ $language['url'] }}" hreflang="{{ $language['code'] }}" lang="{{ $language['code'] }}" @if ($language['current']) aria-current="true" @endif
               class="py-2 underline-offset-4 hover:underline aria-current:font-semibold">{{ $language['label'] }}</a>
        @endforeach
    </nav>
@endif
