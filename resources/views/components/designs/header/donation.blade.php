<header class="border-b border-line bg-paper">
    <div class="relative flex min-h-20 items-stretch justify-between lg:min-h-28">
        <div class="flex min-w-0 items-center gap-6 py-3 ps-gutter">
            <a href="{{ $site->homeUrl }}" class="shrink-0 text-ink no-underline"><x-ui.brand :$site class="h-10 w-auto lg:h-16" text-class="type-small text-xl leading-none sm:text-2xl lg:text-3xl" /></a>
            @if ($site->text('tagline') !== '')
                <p class="hidden max-w-[24ch] border-s border-line ps-6 text-note leading-snug text-muted xl:block">{{ $site->text('tagline') }}</p>
            @endif
        </div>
        <div class="flex items-stretch gap-3 lg:gap-9 {{ $site->donation ? '' : 'pe-gutter' }} in-data-metin:max-lg:ps-gutter">
            @if ($site->menu)
                <nav aria-label="{{ __('site.main_navigation') }}" class="hidden items-center lg:flex"><x-ui.nav :items="$site->menu" gap="gap-x-7" class="justify-end" align="end" /></nav>
            @endif
            <x-ui.search-link :$site show="hidden lg:grid" class="self-center" />
            <x-ui.languages :$site class="hidden items-center lg:flex" />
            <div class="flex items-center lg:hidden"><x-ui.mobile-menu :$site button="border border-ink max-sm:px-3" /></div>
            @if ($site->donation)
                <a href="{{ $site->donation['url'] }}" class="flex items-center bg-accent px-5 text-center text-lg font-bold text-on-accent no-underline hover:underline lg:px-12 lg:text-xl">{{ __('site.donation.button') }}</a>
            @endif
        </div>
    </div>
</header>
