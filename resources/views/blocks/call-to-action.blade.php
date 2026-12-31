@php $title = $text('title'); @endphp
@if ($title !== '')
    @php $link = $link(); @endphp
    <section class="section-band bg-accent text-on-accent">
        <div class="wrap grid gap-8 lg:grid-cols-[3fr_2fr] lg:items-end lg:gap-16">
            <div>
                <h2 class="max-w-[24ch] text-title font-extrabold">{{ $title }}</h2>
                @if ($text('text') !== '')
                    <p class="mt-5 max-w-[55ch] text-lead">{{ $text('text') }}</p>
                @endif
            </div>
            @if ($link)
                <p class="lg:text-right"><a class="button button-brand" href="{{ $link['url'] }}">{{ $link['label'] }}</a></p>
            @endif
        </div>
    </section>
@endif
