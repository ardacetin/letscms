{{-- Siteye özel görünüm: ortak "hero-overlap" yerine geçer. Metin marka renginde bir panelde durur. --}}
@php $picture = $hero->wide ?? $hero->image; @endphp
<section class="hero">
    @if ($picture)
        <x-picture :image="$picture" sizes="100vw" eager class="h-[45vh] min-h-72 lg:h-[62vh]" />
    @endif
    <div class="wrap">
        <div class="relative bg-brand px-gutter py-10 text-on-brand lg:max-w-3xl lg:py-14 {{ $picture ? '-mt-16 lg:-mt-32' : 'mt-section' }}">
            <x-ui.heading :as="$hero->tag" size="type-title">{{ $hero->title }}</x-ui.heading>
            @if ($hero->text !== '')
                <p class="mt-5 max-w-[48ch] text-lead">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-8"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
            @endif
        </div>
    </div>
</section>
