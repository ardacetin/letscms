@php $feature = collect($site->menu)->contains(fn ($item) => $item['children'] !== []) ? ($site->latest(1)[0] ?? null) : null; @endphp
<header class="border-b border-line bg-paper">
    <div class="wrap relative flex min-h-20 items-center justify-between gap-6 py-3 lg:min-h-24">
        <a href="{{ $site->homeUrl }}" class="text-ink no-underline"><x-ui.brand :$site /></a>
        <div class="hidden items-center gap-9 lg:flex">
            @if ($site->menu)
                <nav aria-label="{{ __('site.main_navigation') }}">
                    <ul class="flex flex-wrap justify-end gap-x-8">
                        @foreach ($site->menu as $item)
                            <li>
                                @if ($item['children'])
                                    {{-- Panel, konumlandırılmış en yakın üst öğe olan başlık satırının genişliğini alır. --}}
                                    <details class="nav-drop" data-dropdown>
                                        <summary class="nav-link">{{ $item['label'] }}<x-ui.icon name="chevron" class="size-4!" /></summary>
                                        <div class="absolute inset-x-0 top-full z-40 max-h-[calc(100svh-9rem)] overflow-y-auto bg-tint text-ink shadow-[0_2.5rem_3rem_-2rem_rgb(0_0_0/.4)]">
                                            <div class="grid lg:grid-cols-[1fr_2fr_1fr]">
                                                <div class="flex flex-col justify-between gap-8 bg-brand p-8 text-on-brand xl:p-10">
                                                    <div>
                                                        <p class="type-heading">{{ $item['label'] }}</p>
                                                        @if ($item['description'] !== '')
                                                            <p class="mt-4">{{ $item['description'] }}</p>
                                                        @endif
                                                    </div>
                                                    @if ($item['url'] !== null)<p><a class="font-semibold underline" href="{{ $item['url'] }}">{{ __('site.section_home') }}<span class="sr-only">: {{ $item['label'] }}</span></a></p>@endif
                                                </div>
                                                <ul class="grid content-start gap-x-8 gap-y-2 p-8 sm:grid-cols-2 xl:p-10 {{ $feature ? '' : 'lg:col-span-2' }}">
                                                    @foreach ($item['children'] as $child)
                                                        <li>
                                                            <{{ $child['url'] === null ? 'div' : 'a' }} @if ($child['url'] !== null) href="{{ $child['url'] }}" @endif @if ($child['active']) aria-current="page" @endif class="group block border-t border-line py-4 no-underline">
                                                                <span class="type-small block text-lg leading-snug {{ $child['url'] === null ? '' : 'group-hover:underline' }} group-aria-[current=page]:underline">{{ $child['label'] }}</span>
                                                                @if ($child['description'] !== '')
                                                                    <span class="mt-1 block text-note leading-snug text-muted">{{ $child['description'] }}</span>
                                                                @endif
                                                            </{{ $child['url'] === null ? 'div' : 'a' }}>
                                                            @if ($child['children'])
                                                                <x-ui.menu-list :items="$child['children']" class="-mt-2 mb-3" />
                                                            @endif
                                                        </li>
                                                    @endforeach
                                                </ul>
                                                @if ($feature)
                                                    <div class="group relative p-8 ps-0 xl:p-10 xl:ps-0">
                                                        @if ($feature->picture)
                                                            <x-picture :image="$feature->picture" sizes="20rem" class="mb-4 aspect-4/3" />
                                                        @endif
                                                        <x-ui.label :item="$feature" />
                                                        <p class="type-small mt-1 text-lg leading-snug"><a href="{{ $feature->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $feature->title }}</a></p>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </details>
                                @else
                                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif class="nav-link">{{ $item['label'] }}</a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            <x-ui.search-link :$site />
            <x-ui.languages :$site />
        </div>
        <x-ui.mobile-menu :$site />
    </div>
</header>
