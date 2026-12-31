{{-- Yalnızca bu içeriğin yayında olan dilleri listelenir. Üçten fazlası üst menüyü sıkıştırmasın diye açılır listedir; menü içinde ("inside") hep açık durur. --}}
@props(['site', 'inside' => false])
@if (count($site->languages) > 3 && ! $inside)
    <nav aria-label="{{ __('site.language') }}" {{ $attributes->class('flex') }}>
        <details class="nav-drop relative" data-dropdown>
            <summary class="nav-link">{{ collect($site->languages)->firstWhere('current', true)['label'] ?? __('site.language') }}<x-ui.icon name="chevron" class="size-4!" /></summary>
            <ul class="absolute end-0 top-full z-40 w-48 border border-line bg-paper p-2 text-ink shadow-[0_1.5rem_3rem_-1.5rem_rgb(0_0_0/.35)]">
                @foreach ($site->languages as $language)
                    <li><a href="{{ $language['url'] }}" hreflang="{{ $language['code'] }}" lang="{{ $language['code'] }}" @if ($language['current']) aria-current="true" @endif
                           class="block px-3 py-2.5 no-underline hover:bg-tint aria-current:font-bold">{{ $language['label'] }}</a></li>
                @endforeach
            </ul>
        </details>
    </nav>
@elseif ($site->languages)
    <nav aria-label="{{ __('site.language') }}" {{ $attributes->class('flex flex-wrap gap-x-4') }}>
        @foreach ($site->languages as $language)
            <a href="{{ $language['url'] }}" hreflang="{{ $language['code'] }}" lang="{{ $language['code'] }}" @if ($language['current']) aria-current="true" @endif
               class="py-2 underline-offset-4 hover:underline aria-current:font-semibold">{{ $language['label'] }}</a>
        @endforeach
    </nav>
@endif
