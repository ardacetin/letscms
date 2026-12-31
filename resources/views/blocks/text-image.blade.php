@if ($title !== '' || $html->toHtml() !== '' || $video)
    <section class="wrap section-gap grid items-center gap-10 lg:gap-20 {{ $picture || $video ? 'lg:grid-cols-2' : '' }}">
        <div>
            @if ($title !== '')
                <x-ui.heading class="mb-6">{{ $title }}</x-ui.heading>
            @endif
            <div class="prose">{{ $html }}</div>
        </div>
        @if ($video)
            @php $watch = 'https://www.youtube.com/watch?v='.$video; @endphp
            <div class="{{ $side === 'left' ? 'lg:order-first' : '' }}">
                @if ($consent)
                    @include('tools.embed', ['service' => 'youtube', 'url' => 'https://www.youtube-nocookie.com/embed/'.$video, 'link' => $watch, 'title' => $title ?: 'YouTube', 'picture' => $picture] + $consent)
                @else
                    @if ($picture)<x-picture :image="$picture" sizes="(min-width: 64rem) 36rem, 92vw" class="aspect-video" />@endif
                    <p class="mt-3"><a class="text-link" href="{{ $watch }}" target="_blank" rel="noopener noreferrer">{{ __('site.consent.blocked.watch') }}</a></p>
                @endif
            </div>
        @elseif ($picture)
            <figure class="{{ $side === 'left' ? 'lg:order-first' : '' }}">
                <x-picture :image="$picture" sizes="(min-width: 64rem) 36rem, 92vw" class="aspect-4/3" />
                @if ($picture['caption'])
                    <figcaption class="mt-3 text-sm text-muted">{{ $picture['caption'] }}</figcaption>
                @endif
            </figure>
        @endif
    </section>
@endif
