<section class="hero bg-paper">
    <div class="wrap grid content-between gap-y-10 lg:min-h-[min(78svh,54rem)] lg:gap-y-16 pt-14 pb-section lg:pt-24">
        <x-ui.heading :as="$hero->tag" :size="$hero->displaySize(70)">{{ $hero->title }}</x-ui.heading>
        @if ($hero->text !== '' || $hero->link)
            <div class="lg:ml-auto lg:w-5/12 lg:border-l-8 lg:border-accent lg:pl-10">
                @if ($hero->text !== '')
                    <p class="max-w-[46ch] text-lead">{{ $hero->text }}</p>
                @endif
                @if ($hero->link)
                    <p class="{{ $hero->text !== '' ? 'mt-8' : '' }}"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
                @endif
            </div>
        @endif
    </div>
</section>
