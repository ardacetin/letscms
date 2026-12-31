<header class="border-b border-line bg-paper">
    <div class="wrap relative flex min-h-20 items-center justify-between gap-6 py-3">
        <a href="{{ $site->homeUrl }}" class="text-ink no-underline"><x-ui.brand :$site /></a>
        <div class="hidden items-center gap-10 lg:flex">
            @if ($site->menu)
                <nav aria-label="{{ __('site.main_navigation') }}"><x-ui.nav :items="$site->menu" align="end" /></nav>
            @endif
            <x-ui.search-link :$site />
            <x-ui.languages :$site />
        </div>
        <x-ui.mobile-menu :$site />
    </div>
</header>
