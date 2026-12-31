<header class="border-line bg-paper max-xl:border-b xl:fixed xl:inset-y-0 xl:start-0 xl:z-30 xl:w-(--rail-width,17rem) xl:overflow-y-auto xl:border-e">
    <div class="wrap relative flex min-h-20 items-center justify-between gap-6 py-3 xl:h-full xl:min-h-0 xl:flex-col xl:items-stretch xl:justify-start xl:gap-12 xl:px-8 xl:py-10">
        <a href="{{ $site->homeUrl }}" class="text-ink no-underline"><x-ui.brand :$site class="h-10 w-auto xl:h-14" text-class="type-small text-2xl xl:text-3xl" /></a>
        @if ($site->menu)
            <nav aria-label="{{ __('site.main_navigation') }}" class="hidden xl:block">
                <ul class="-mx-8">
                    @foreach ($site->menu as $item)
                        @php $open = $item['active'] || collect($item['children'])->contains('active', true); @endphp
                        <li class="border-t border-line last:border-b">
                            @if ($item['children'])
                                <details class="nav-drop" @if ($open) open @endif>
                                    <summary class="flex min-h-14 items-center justify-between gap-3 px-8 text-lg font-semibold hover:bg-tint">{{ $item['label'] }}<x-ui.icon name="chevron" class="size-4!" /></summary>
                                    <ul class="px-8 pb-4">
                                        @foreach ([$item, ...$item['children']] as $child)
                                            <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif class="block py-2 text-muted no-underline hover:underline aria-[current=page]:font-bold aria-[current=page]:text-ink">{{ $child['label'] }}</a></li>
                                        @endforeach
                                    </ul>
                                </details>
                            @else
                                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                   class="flex min-h-14 items-center px-8 text-lg font-semibold no-underline hover:bg-tint aria-[current=page]:bg-brand aria-[current=page]:text-on-brand">{{ $item['label'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif
        <div class="mt-auto hidden space-y-5 text-note leading-snug text-muted xl:block">
            @if ($site->text('tagline') !== '')
                <p>{{ $site->text('tagline') }}</p>
            @endif
            <x-ui.search-link :$site text show="flex" />
            <x-ui.contact-lines :$site :address="false" />
            <x-ui.languages :$site inside />
        </div>
        <x-ui.mobile-menu :$site hide="xl:hidden" />
    </div>
</header>
