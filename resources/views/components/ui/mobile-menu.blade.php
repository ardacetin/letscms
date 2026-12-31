{{--
    Dar ekran menüsü. Üst menü görünümü "relative" bir satır olmalıdır; panel o satırın altına açılır.
    hide: menünün gizlendiği genişlik. Ek içerik $slot ile bağlantıların altına gelir.
--}}
@props(['site', 'hide' => 'lg:hidden', 'items' => null, 'button' => 'border border-current', 'search' => true])
@php
    $items ??= $site->menu;
    $search = $search && $site->searchUrl();
    $design = app(App\Design\SiteDesign::class);
    $full = $design->option('mobile_menu') === 'tam-ekran';
    $face = $design->option('mobile_button') ?? 'ikisi';
@endphp
@if ($items || $site->languages || $search)
    <details class="site-menu {{ $full ? 'site-menu-full' : '' }} {{ $hide }}" data-menu @if ($full) data-fullscreen @endif>
        <summary class="flex min-h-11 items-center gap-2 rounded-control px-4 font-semibold {{ $button }}">
            @if ($face !== 'metin')<x-ui.icon name="menu" class="when-closed" /><x-ui.icon name="close" class="when-open" />@endif
            <span @class(['sr-only' => $face === 'simge'])>{{ __('site.menu') }}</span>
        </summary>
        <div class="{{ $full ? 'fixed inset-0 z-50 overflow-y-auto pt-24 pb-10' : 'absolute inset-x-0 top-full z-50 max-h-[calc(100dvh-5rem)] overflow-y-auto border-b border-line pt-2 pb-6' }} bg-paper px-gutter text-ink">
            @if ($search)
                <x-ui.search :service="$site->search" id="menu-arama" class="mt-4 mb-2" />
            @endif
            <nav aria-label="{{ __('site.main_navigation') }}">
                <ul class="divide-y divide-line">
                    @foreach ($items as $item)
                        <li>
                            <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                               class="block py-4 text-lg font-medium no-underline aria-[current=page]:font-bold">{{ $item['label'] }}</a>
                            @if ($item['children'] ?? [])
                                <ul class="pb-3 ps-4">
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
            <x-ui.languages :$site inside class="pt-4" />
        </div>
    </details>
@endif
