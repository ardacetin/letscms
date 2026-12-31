@php $picture = $hero->wide ?? $hero->image; @endphp
<section class="hero relative isolate flex min-h-[min(92svh,58rem)] items-end overflow-hidden bg-brand {{ $picture ? 'text-white' : 'text-on-brand' }}">
    @if ($picture)
        <x-picture :image="$picture" sizes="100vw" eager class="absolute inset-0 -z-10 h-full rounded-none!" />
        <div class="absolute inset-0 -z-10 bg-linear-to-t from-black/85 via-black/35 via-55% to-transparent"></div>
    @endif
    <div class="wrap grid gap-x-16 gap-y-7 pt-48 pb-12 lg:grid-cols-[2fr_1fr] lg:items-end lg:pb-16">
        <x-ui.heading :as="$hero->tag" :size="$hero->displaySize(36)">{{ $hero->title }}</x-ui.heading>
        <div>
            @if ($hero->text !== '')
                <p class="max-w-[42ch] text-lead">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-7"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
            @endif
        </div>
    </div>
</section>
