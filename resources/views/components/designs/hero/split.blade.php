<section class="hero section-band bg-brand text-on-brand">
    <div class="wrap grid items-center gap-12 {{ $hero->image ? 'lg:grid-cols-2 lg:gap-16' : '' }}">
        <div>
            <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()">{{ $hero->title }}</x-ui.heading>
            @if ($hero->text !== '')
                <p class="mt-6 max-w-[48ch] text-lead">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-9"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
            @endif
        </div>
        @if ($hero->image)
            <div class="hero-media"><x-picture :image="$hero->image" sizes="(min-width: 64rem) 46rem, 92vw" eager class="aspect-5/4" /></div>
        @endif
    </div>
</section>
