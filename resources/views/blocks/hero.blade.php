@php $title = $text('title'); @endphp
@if ($title !== '')
    @php
        $picture = $picture('hero_image');
        $link = $link();
        $tag = $headingTag();
    @endphp
    <section class="hero section-band bg-brand text-on-brand">
        <div class="wrap grid items-center gap-12 {{ $picture ? 'lg:grid-cols-[6fr_5fr] lg:gap-20' : '' }}">
            <div>
                <{{ $tag }} class="text-title font-extrabold">{{ $title }}</{{ $tag }}>
                @if ($text('text') !== '')
                    <p class="mt-6 max-w-[48ch] text-lead">{{ $text('text') }}</p>
                @endif
                @if ($link)
                    <p class="mt-9"><a class="button" href="{{ $link['url'] }}">{{ $link['label'] }}</a></p>
                @endif
            </div>
            @if ($picture)
                <div class="hero-media"><x-picture :image="$picture" sizes="(min-width: 64rem) 34rem, 92vw" eager class="aspect-5/4" /></div>
            @endif
        </div>
    </section>
@endif
