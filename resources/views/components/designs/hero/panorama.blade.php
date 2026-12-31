@php $picture = $hero->wide ?? $hero->image; @endphp
<section class="hero bg-paper">
    <div class="wrap grid gap-x-16 gap-y-6 pt-12 pb-12 lg:grid-cols-[7fr_5fr] lg:items-end lg:pt-20 lg:pb-16">
        <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()">{{ $hero->title }}</x-ui.heading>
        <div class="lg:pb-2">
            @if ($hero->text !== '')
                <p class="max-w-[52ch] text-lead text-muted">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-5"><a class="inline-block py-1 text-lead font-bold underline decoration-accent decoration-[3px] underline-offset-8" href="{{ $hero->link['url'] }}">{{ $hero->link['label'] }}</a></p>
            @endif
        </div>
    </div>
    @if ($picture)
        <x-picture :image="$picture" sizes="100vw" eager class="aspect-4/3 rounded-none! sm:aspect-video lg:aspect-21/8" />
    @endif
</section>
