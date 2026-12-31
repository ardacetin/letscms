@php [$left, $right] = array_pad(array_chunk($site->menu, max(1, (int) ceil(count($site->menu) / 2))), 2, []); @endphp
<header class="bg-paper">
    <div class="wrap relative flex min-h-20 items-center justify-between gap-6 py-4 lg:grid lg:min-h-32 lg:grid-cols-[1fr_auto_1fr] lg:gap-12">
        <nav aria-label="{{ __('site.main_navigation') }}" class="hidden lg:block">
            <x-ui.nav :items="$left" />
        </nav>
        <a href="{{ $site->homeUrl }}" class="text-ink no-underline lg:text-center">
            <x-ui.brand :$site class="h-10 w-auto lg:h-16" text-class="type-small text-2xl lg:text-4xl" />
        </a>
        <div class="hidden items-center justify-end {{ $site->searchUrl() ? 'gap-5' : 'gap-8' }} lg:flex">
            @if ($right)
                <nav aria-label="{{ __('site.main_navigation_more') }}"><x-ui.nav :items="$right" class="justify-end" align="end" /></nav>
            @endif
            <x-ui.search-link :$site />
            <x-ui.languages :$site class="border-s border-line ps-6" />
        </div>
        <x-ui.mobile-menu :$site />
    </div>
</header>
