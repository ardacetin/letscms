<footer class="border-t-4 border-ink bg-paper text-ink">
    <div class="wrap grid gap-x-grid gap-y-12 py-12 lg:grid-cols-[1fr_3fr] lg:py-16">
        <div>
            <p class="type-heading">{{ $site->name }}</p>
            <x-ui.contact-lines :$site class="mt-5 text-[.9375rem] text-muted" />
        </div>
        <div class="space-y-10">
            @if ($site->imprint)
                <section aria-labelledby="kunye-baslik">
                    <h2 id="kunye-baslik" class="type-small border-b border-ink pb-3 text-xl">{{ __('site.footer.imprint') }}</h2>
                    <dl class="grid gap-x-grid sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($site->imprint as $line)
                            <div class="border-b border-line py-3"><dt class="text-[.9375rem] text-muted">{{ $line['label'] }}</dt><dd class="font-semibold">{{ $line['value'] }}</dd></div>
                        @endforeach
                    </dl>
                </section>
            @endif
            @if ($site->categories)
                <nav aria-label="{{ __('site.news.categories') }}">
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($site->categories as $category)
                            <li><a href="{{ $category['url'] }}" class="tone tone-{{ $category['tone'] }} inline-flex min-h-11 items-center bg-(--tone) px-4 font-bold text-(--on-tone) no-underline hover:underline">{{ $category['label'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            @endif
        </div>
    </div>
    @if ($site->footerMenu || $site->social)
        <div class="bg-ink text-paper">
            <div class="wrap flex flex-wrap justify-between gap-x-12 gap-y-3 py-5 text-[.9375rem]">
                <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" list="flex flex-wrap gap-x-6" />
                <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" list="flex flex-wrap gap-x-6" />
            </div>
        </div>
    @endif
</footer>
