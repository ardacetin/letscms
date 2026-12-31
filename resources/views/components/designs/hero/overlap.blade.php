@php $picture = $hero->wide ?? $hero->image; @endphp
<section class="hero bg-paper {{ $picture ? '' : 'pt-section' }}">
    @if ($picture)
        <div class="lg:ps-[14vw]"><x-picture :image="$picture" sizes="(min-width: 64rem) 86vw, 100vw" eager class="aspect-4/3 rounded-none! lg:aspect-auto lg:h-[min(72svh,44rem)]" /></div>
    @endif
    <div class="wrap">
        <div class="relative border-t-8 border-accent bg-paper lg:w-7/12 {{ $picture ? '-mt-20 p-7 pb-0 max-sm:-ms-(--spacing-gutter) sm:p-12 sm:pb-0 lg:-mt-56 lg:-ms-10 lg:pt-14 lg:pe-20 lg:ps-10' : 'pt-10' }}">
            <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()">{{ $hero->title }}</x-ui.heading>
            @if ($hero->text !== '')
                <p class="mt-6 max-w-[48ch] text-lead text-muted">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-8"><x-ui.button :href="$hero->link['url']" tone="brand">{{ $hero->link['label'] }}</x-ui.button></p>
            @endif
        </div>
    </div>
    <div class="h-section"></div>
</section>
