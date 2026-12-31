{{-- Siteye özel açılış: görsel tam genişlikte, metin alt kenarına biner. --}}
@php $title = $text('title'); @endphp
@if ($title !== '')
    @php
        $picture = $picture('hero_image');
        $link = $link();
        $tag = $headingTag();
    @endphp
    <section class="hero">
        @if ($picture)
            <x-picture :image="$picture" sizes="100vw" eager class="h-[45vh] min-h-72 lg:h-[62vh]" />
        @endif
        <div class="wrap">
            <div class="relative bg-brand px-gutter py-10 text-on-brand lg:max-w-3xl lg:py-14 {{ $picture ? '-mt-16 lg:-mt-32' : 'mt-section' }}">
                <{{ $tag }} class="text-title font-bold">{{ $title }}</{{ $tag }}>
                @if ($text('text') !== '')
                    <p class="mt-5 max-w-[48ch] text-lead">{{ $text('text') }}</p>
                @endif
                @if ($link)
                    <p class="mt-8"><a class="button" href="{{ $link['url'] }}">{{ $link['label'] }}</a></p>
                @endif
            </div>
        </div>
    </section>
@endif
