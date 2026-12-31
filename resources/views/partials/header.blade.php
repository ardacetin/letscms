@php $items = $menus->items('header'); @endphp
<header class="border-b border-line bg-paper">
    <div class="wrap relative flex min-h-20 items-center justify-between gap-6 py-3">
        <a href="{{ $urls->homeLink($locale) }}" class="text-ink no-underline">@include('partials.brand')</a>

        <div class="hidden items-center gap-10 lg:flex">
            @if ($items)
                <nav aria-label="{{ __('site.main_navigation') }}">
                    <ul class="flex gap-8">
                        @foreach ($items as $item)
                            <li>
                                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                   class="block py-2 font-medium no-underline decoration-accent decoration-[3px] underline-offset-8 hover:underline aria-[current=page]:underline">{{ $item['label'] }}</a>
                            </li>
                        @endforeach
                    </ul>
                </nav>
            @endif
            @include('partials.languages')
        </div>

        @if ($items || count($alternates) > 1)
            <details class="site-menu lg:hidden">
                <summary class="flex min-h-11 items-center rounded-control border border-ink px-4 font-semibold">{{ __('site.menu') }}</summary>
                <div class="absolute inset-x-0 top-full z-40 border-b border-line bg-paper px-gutter pt-2 pb-6">
                    <nav aria-label="{{ __('site.main_navigation') }}">
                        <ul class="divide-y divide-line">
                            @foreach ($items as $item)
                                <li>
                                    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                                       class="block py-4 text-lg font-medium no-underline aria-[current=page]:font-bold">{{ $item['label'] }}</a>
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                    <div class="pt-4">@include('partials.languages')</div>
                </div>
            </details>
        @endif
    </div>
</header>
