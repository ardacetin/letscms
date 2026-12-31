{{-- $overlay: sayfa, üzerine binilebilecek koyu görselli bir açılışla başlıyor. --}}
<header class="{{ $overlay ? 'absolute inset-x-0 top-0 z-30 bg-linear-to-b from-black/70 to-transparent pb-10 text-white' : 'bg-brand text-on-brand' }}">
    <div class="wrap relative flex min-h-20 items-center justify-between gap-6 py-4 lg:min-h-28">
        <a href="{{ $site->homeUrl }}" class="no-underline"><x-ui.brand :$site class="h-10 w-auto lg:h-14" text-class="type-small text-2xl lg:text-3xl" /></a>
        <div class="hidden items-center gap-10 lg:flex">
            @if ($site->menu)
                <nav aria-label="{{ __('site.main_navigation') }}"><x-ui.nav :items="$site->menu" gap="gap-x-9" class="justify-end" align="end" /></nav>
            @endif
            <x-ui.search-link :$site />
            <x-ui.languages :$site />
        </div>
        <x-ui.mobile-menu :$site button="border border-current backdrop-blur-sm" />
    </div>
</header>
