@php
    // Alt bağlantısı olan menü renkli şeride sığmaz; kategori olmasa da üstteki satırda açılır.
    $opens = collect($site->menu)->contains(fn (array $item) => $item['children'] !== []);
    $strip = $site->categories ?: ($opens ? [] : $site->menu);
@endphp
<header class="bg-paper">
    <div class="wrap">
        <div class="relative flex min-h-14 max-lg:-mx-(--spacing-gutter) max-lg:px-gutter items-center justify-between gap-6 text-note">
            <x-ui.date :date="App\Support\SiteTime::now()" format="j F Y, l" class="font-semibold lg:flex-1" />
            @if (($site->categories || $opens) && $site->menu)
                <nav aria-label="{{ __('site.main_navigation') }}" class="hidden lg:block"><x-ui.nav :items="$site->menu" gap="gap-x-6" class="justify-center" /></nav>
            @endif
            <div class="flex items-center justify-end gap-6 lg:flex-1">
                <x-ui.search-link :$site show="hidden lg:grid" />
                <x-ui.languages :$site class="hidden lg:flex" />
                <x-ui.mobile-menu :$site button="border border-ink" />
            </div>
        </div>
        <div class="border-t-4 border-ink pt-3 pb-4 lg:pt-4 lg:pb-6">
            <a href="{{ $site->homeUrl }}" class="block text-ink no-underline">
                @if ($site->logo)
                    <x-ui.brand :$site class="mx-auto h-16 w-auto lg:h-28" />
                @else
                    <span class="fit block" style="--chars: {{ max(8, mb_strlen($site->name)) }}; --fit-max: 10rem"><span class="pb-[.12em] text-center">{{ $site->name }}</span></span>
                @endif
            </a>
            @if ($site->text('tagline') !== '')
                <p class="mt-2 text-center text-muted max-lg:hidden">{{ $site->text('tagline') }}</p>
            @endif
        </div>
    </div>
    @if ($strip)
        <nav aria-label="{{ $site->categories ? __('site.news.categories') : __('site.main_navigation') }}" class="wrap max-lg:px-0">
            <ul class="shelf flex snap-none! max-lg:px-gutter">
                @foreach ($strip as $item)
                    <li class="flex-1 max-lg:shrink-0">
                        <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif
                           class="tone {{ isset($item['tone']) ? 'tone-'.$item['tone'] : '' }} flex min-h-12 items-center justify-center bg-(--tone) px-5 font-bold whitespace-nowrap text-(--on-tone) no-underline -outline-offset-6! hover:underline aria-[current=page]:underline aria-[current=page]:decoration-4 aria-[current=page]:underline-offset-6">{{ $item['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>
    @endif
</header>
