@php [$sections, $single] = collect($site->menu)->partition(fn ($item) => $item['children'] !== []); @endphp
<footer class="bg-tint text-ink">
    <div class="wrap py-section">
        <div class="mb-12 flex flex-wrap items-end justify-between gap-x-16 gap-y-6 border-b-2 border-ink pb-8">
            <a href="{{ $site->homeUrl }}" class="text-ink no-underline"><x-ui.brand :$site class="h-12 w-auto lg:h-16" text-class="type-heading" /></a>
            @if ($site->text('tagline') !== '')
                <p class="max-w-[42ch] text-lead text-muted">{{ $site->text('tagline') }}</p>
            @endif
        </div>
        <div class="grid gap-x-grid gap-y-10 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-[repeat(auto-fit,minmax(11rem,1fr))]">
            @foreach ($sections as $section)
                <nav aria-label="{{ $section['label'] }}">
                    <p class="type-small mb-3 text-lg"><a class="text-link" href="{{ $section['url'] }}">{{ $section['label'] }}</a></p>
                    <ul class="space-y-1">
                        @foreach ($section['children'] as $child)
                            <li><a class="text-link text-muted" href="{{ $child['url'] }}">{{ $child['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endforeach
            @if ($single->isNotEmpty())
                <nav aria-label="{{ __('site.main_navigation') }}">
                    <ul class="space-y-2">
                        @foreach ($single as $item)
                            <li><a class="type-small text-link text-lg" href="{{ $item['url'] }}">{{ $item['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
        @if ($site->footerMenu || $site->social)
            <div class="mt-14 flex flex-wrap justify-between gap-x-12 gap-y-4 border-t border-line pt-6 text-[.9375rem]">
                <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" list="flex flex-wrap gap-x-6" />
                <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" list="flex flex-wrap gap-x-6" />
            </div>
        @endif
    </div>
</footer>
