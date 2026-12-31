@php
    $cards = $cards();
    $title = $text('title');
    $heading = $title !== '' ? 'h3' : 'h2';
@endphp
@if ($cards->isNotEmpty())
    <section class="wrap section-gap">
        @if ($title !== '')
            <h2 class="mb-10 max-w-[20ch] text-heading font-bold lg:mb-14">{{ $title }}</h2>
        @endif
        @if ($input('layout') === 'list')
            <ul class="border-t border-line">
                @foreach ($cards as $card)
                    <li class="group relative grid gap-x-10 gap-y-3 border-b border-line py-8 md:grid-cols-[2fr_3fr_auto] md:items-center">
                        <{{ $heading }} class="text-2xl font-bold leading-tight">{{ $card['title'] }}</{{ $heading }}>
                        <div>
                            @if ($card['text'] !== '')
                                <p class="max-w-prose text-muted">{{ $card['text'] }}</p>
                            @endif
                            @if ($card['link'])
                                <a class="mt-2 inline-block py-1 font-semibold underline after:absolute after:inset-0" href="{{ $card['link']['url'] }}">{{ $card['link']['label'] }}<span class="sr-only">: {{ $card['title'] }}</span></a>
                            @endif
                        </div>
                        @if ($card['picture'])
                            <x-picture :image="$card['picture']" sizes="(min-width: 48rem) 11rem, 92vw" class="aspect-4/3 md:w-44" />
                        @endif
                    </li>
                @endforeach
            </ul>
        @else
            <ul class="grid gap-x-10 gap-y-14 sm:grid-cols-2 {{ $cards->count() % 3 === 0 || $cards->count() > 4 ? 'lg:grid-cols-3' : '' }}">
                @foreach ($cards as $card)
                    <li class="relative">
                        @if ($card['picture'])
                            <x-picture :image="$card['picture']" sizes="(min-width: 64rem) 25rem, (min-width: 40rem) 45vw, 92vw" class="mb-5 aspect-4/3" />
                        @endif
                        <{{ $heading }} class="text-xl font-bold leading-snug">{{ $card['title'] }}</{{ $heading }}>
                        @if ($card['text'] !== '')
                            <p class="mt-2 text-muted">{{ $card['text'] }}</p>
                        @endif
                        @if ($card['link'])
                            <a class="mt-3 inline-block py-1 font-semibold underline after:absolute after:inset-0" href="{{ $card['link']['url'] }}">{{ $card['link']['label'] }}<span class="sr-only">: {{ $card['title'] }}</span></a>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endif
