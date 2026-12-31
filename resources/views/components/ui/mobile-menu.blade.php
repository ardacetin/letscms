{{--
    Dar ekran menüsü. Üst menü görünümü "relative" bir satır olmalıdır; panel o satırın altına açılır.
    hide: menünün gizlendiği genişlik. Ek içerik $slot ile bağlantıların altına gelir.
--}}
@props(['site', 'hide' => 'lg:hidden', 'items' => null, 'button' => 'border border-current'])
@php $items ??= $site->menu; @endphp
@if ($items || $site->languages)
    <details class="site-menu {{ $hide }}" data-menu>
        <summary class="flex min-h-11 items-center gap-2 rounded-control px-4 font-semibold {{ $button }}">
            <x-ui.icon name="menu" class="when-closed" /><x-ui.icon name="close" class="when-open" />{{ __('site.menu') }}
        </summary>
        <div class="absolute inset-x-0 top-full z-50 max-h-[calc(100dvh-5rem)] overflow-y-auto border-b border-line bg-paper px-gutter pt-2 pb-6 text-ink">
            <nav aria-label="{{ __('site.main_navigation') }}">
                <ul class="divide-y divide-line">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                               class="block py-4 text-lg font-medium no-underline aria-[current=page]:font-bold">{{ $item['label'] }}</a>
                            @if ($item['children'] ?? [])
                                <ul class="pb-3 pl-4">
                                    @foreach ($item['children'] as $child)
                                        <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif
                                               class="block py-2.5 text-muted no-underline aria-[current=page]:font-bold aria-[current=page]:text-ink">{{ $child['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
            {{ $slot }}
            <x-ui.languages :$site class="pt-4" />
        </div>
    </details>
@endif
