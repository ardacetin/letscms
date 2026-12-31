{{-- Panel <details> içindedir: betik yüklenmese de açılıp kapanır. --}}
<header class="bg-paper">
    <div class="wrap flex min-h-24 items-center justify-between gap-6 py-4">
        <a href="{{ $site->homeUrl }}" class="text-ink no-underline"><x-ui.brand :$site class="h-10 w-auto lg:h-12" text-class="type-small text-2xl lg:text-3xl" /></a>
        @if ($site->menu)
            <details class="site-menu" data-menu data-fullscreen>
                <summary class="relative z-60 flex min-h-12 items-center gap-3 text-lg font-semibold [details[open]>&]:text-on-brand">
                    <span class="when-closed">{{ __('site.menu') }}</span><span class="when-open">{{ __('site.close') }}</span>
                    <span class="grid size-12 place-items-center rounded-full bg-accent text-on-accent"><x-ui.icon name="menu" class="when-closed" /><x-ui.icon name="close" class="when-open" /></span>
                </summary>
                <div class="fixed inset-0 z-50 overflow-y-auto bg-brand text-on-brand">
                    <div class="wrap grid min-h-full content-between gap-12 pt-28 pb-10 lg:grid-cols-[3fr_1fr] lg:pt-32 lg:pb-14">
                        <nav aria-label="{{ __('site.main_navigation') }}">
                            <ul class="space-y-2">
                                @foreach ($site->menu as $item)
                                    <li class="lg:grid lg:grid-cols-[minmax(0,3fr)_2fr] lg:items-baseline lg:gap-10">
                                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                           class="type-title block w-fit no-underline decoration-accent decoration-4 underline-offset-[.14em] hover:underline aria-[current=page]:underline {{ count($site->menu) > 6 ? 'text-[clamp(1.75rem,4vw,3rem)]!' : '' }}">{{ $item['label'] }}</a>
                                        @if ($item['children'])
                                            <ul class="flex flex-wrap gap-x-6 py-1">
                                                @foreach ($item['children'] as $child)
                                                    <li><a class="text-link" href="{{ $child['url'] }}">{{ $child['label'] }}</a></li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </nav>
                        <div class="flex flex-wrap items-end gap-x-14 gap-y-8 lg:flex-col lg:items-start lg:justify-end">
                            <x-ui.search-link :$site text show="flex" />
                            <x-ui.contact-lines :$site />
                            <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" list="flex flex-wrap gap-x-6 lg:block" />
                            <x-ui.languages :$site inside />
                        </div>
                    </div>
                </div>
            </details>
        @else
            <div class="flex items-center gap-6"><x-ui.search-link :$site /><x-ui.languages :$site /></div>
        @endif
    </div>
</header>
