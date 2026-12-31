<section class="hero bg-paper">
    <div class="wrap grid gap-x-20 gap-y-14 py-section {{ $hero->facts ? 'lg:grid-cols-[5fr_7fr]' : '' }}">
        <div class="lg:sticky lg:top-12 lg:self-start">
            <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()">{{ $hero->title }}</x-ui.heading>
            @if ($hero->text !== '')
                <p class="mt-6 max-w-[44ch] text-lead text-muted">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-9"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
            @endif
        </div>
        @if ($hero->facts)
            <dl class="border-t-2 border-ink">
                @foreach ($hero->facts as $fact)
                    <div class="flex flex-col-reverse gap-x-10 gap-y-1 border-b-2 border-ink py-5 sm:flex-row sm:items-baseline sm:justify-between lg:py-6">
                        <dt class="text-lead sm:max-w-[18ch]">{{ $fact['label'] }}</dt>
                        <dd class="{{ mb_strlen($fact['value']) > 9 ? 'type-title' : 'type-display' }} text-brand tabular-nums sm:text-end"><bdi>{{ $fact['value'] }}</bdi></dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </div>
</section>
