<header class="bg-paper">
    <div class="wrap relative grid grid-cols-[1fr_auto] items-center gap-x-6 gap-y-4 py-5 lg:grid-cols-[1fr_minmax(20rem,2fr)_1fr] lg:gap-x-12 lg:py-7">
        <a href="{{ $site->homeUrl }}" class="text-ink no-underline"><x-ui.brand :$site class="h-10 w-auto lg:h-12" text-class="type-small text-2xl lg:text-3xl" /></a>
        <x-ui.mobile-menu :$site :search="false" />
        @if ($site->search)
            <x-ui.search :service="$site->search" id="ust-arama" class="col-span-full lg:col-span-1 lg:col-start-2 lg:row-start-1" />
        @elseif ($site->text('tagline') !== '')
            <p class="hidden text-center text-lead text-muted lg:block">{{ $site->text('tagline') }}</p>
        @endif
        <div class="hidden items-center justify-end gap-6 text-note text-muted lg:col-start-3 lg:flex">
            <x-ui.date :date="App\Support\SiteTime::now()" format="j F Y, l" />
            <x-ui.languages :$site />
        </div>
    </div>
    @if ($site->menu)
        <nav aria-label="{{ __('site.main_navigation') }}" class="hidden border-y border-line bg-tint lg:block">
            <x-ui.nav :items="$site->menu" gap="gap-x-10" class="wrap relative min-h-14 font-semibold" />
        </nav>
    @endif
</header>
