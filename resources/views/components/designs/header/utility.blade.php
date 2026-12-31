<header class="bg-paper">
    @if ($site->utility || $site->phone !== '' || $site->languages || $site->searchUrl())
        <div class="hidden bg-brand text-sm text-on-brand lg:block">
            <div class="wrap flex min-h-11 items-center justify-between gap-8">
                <x-ui.link-list :items="$site->utility" :label="__('site.utility_navigation')" list="flex flex-wrap gap-x-7" />
                <div class="ms-auto flex items-center gap-7">
                    @if ($site->phone !== '')
                        <a class="text-link font-semibold" href="{{ $site->phoneHref() }}"><bdi dir="ltr">{{ $site->phone }}</bdi></a>
                    @endif
                    <x-ui.search-link :$site />
                    <x-ui.languages :$site />
                </div>
            </div>
        </div>
    @endif
    <div class="border-b-2 border-brand">
        <div class="wrap relative flex min-h-20 items-center justify-between gap-10 py-3 lg:min-h-24">
            <a href="{{ $site->homeUrl }}" class="text-ink no-underline"><x-ui.brand :$site class="h-10 w-auto lg:h-14" text-class="type-small text-2xl lg:text-3xl" /></a>
            @if ($site->menu)
                <nav aria-label="{{ __('site.main_navigation') }}" class="hidden text-lead lg:block"><x-ui.nav :items="$site->menu" gap="gap-x-9" class="justify-end" align="end" /></nav>
            @endif
            <x-ui.mobile-menu :$site>
                <x-ui.link-list :items="$site->utility" :label="__('site.utility_navigation')" class="mt-4 border-t border-line pt-4 text-muted" />
                @if ($site->phone !== '')
                    <p class="mt-4"><a class="font-semibold underline" href="{{ $site->phoneHref() }}"><bdi dir="ltr">{{ $site->phone }}</bdi></a></p>
                @endif
            </x-ui.mobile-menu>
        </div>
    </div>
</header>
