<footer class="bg-tint text-ink">
    <div class="wrap grid gap-x-20 gap-y-14 py-section {{ $site->hours ? 'lg:grid-cols-[1fr_1fr]' : '' }}">
        <div class="flex flex-col items-start">
            <h2 class="type-small text-xl">{{ __('site.contact.address') }}</h2>
            @if ($site->address !== '')
                <address class="type-heading mt-5 whitespace-pre-line not-italic">{{ $site->address }}</address>
            @endif
            @if ($site->mapUrl)
                <x-ui.button :href="$site->mapUrl" tone="brand" rel="noopener" class="mt-8">{{ __('site.footer.directions') }}</x-ui.button>
            @endif
        </div>
        @if ($site->hours)
            <div>
                <h2 class="type-small text-xl">{{ __('site.footer.hours') }}</h2>
                <dl class="mt-5 border-t-2 border-ink text-lead">
                    @foreach ($site->hours as $line)
                        <div class="flex flex-wrap justify-between gap-x-8 border-b border-line py-3.5"><dt>{{ $line['label'] }}</dt><dd class="font-bold tabular-nums"><bdi>{{ $line['value'] }}</bdi></dd></div>
                    @endforeach
                </dl>
            </div>
        @endif
    </div>
    <div class="bg-brand text-on-brand">
        <div class="wrap flex flex-wrap items-center gap-x-10 gap-y-3 py-6">
            <p class="type-small me-auto text-xl">{{ $site->name }}</p>
            <x-ui.contact-lines :$site :address="false" class="flex flex-wrap gap-x-8 space-y-0!" />
            <x-ui.link-list :items="$site->footerMenu" :label="__('site.footer_navigation')" list="flex flex-wrap gap-x-6" />
        </div>
    </div>
</footer>
