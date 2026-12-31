@if ($title !== '')
    <section class="section-band bg-accent text-on-accent">
        <div class="wrap grid gap-8 lg:grid-cols-[3fr_2fr] lg:items-end lg:gap-16">
            <div>
                <x-ui.heading size="type-title" class="max-w-[24ch]">{{ $title }}</x-ui.heading>
                @if ($text !== '')
                    <p class="mt-5 max-w-[55ch] text-lead">{{ $text }}</p>
                @endif
            </div>
            @if ($link)
                <p class="lg:text-right"><x-ui.button :href="$link['url']" tone="brand">{{ $link['label'] }}</x-ui.button></p>
            @endif
        </div>
    </section>
@endif
