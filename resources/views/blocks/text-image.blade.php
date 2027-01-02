@if ($title !== '' || $html->toHtml() !== '' || $video)
    @php $worded = $title !== '' || $html->toHtml() !== ''; @endphp
    <x-ui.section :section="$section ?? null" class="grid items-center gap-10 lg:gap-20 {{ $worded && ($picture || $video) ? 'lg:grid-cols-2' : '' }}">
        @if ($worded)<div>
            @if ($title !== '')
                <x-ui.heading class="mb-6">{{ $title }}</x-ui.heading>
            @endif
            <div class="prose">{{ $html }}</div>
        </div>@endif
        @if ($video)
            @php $watch = 'https://www.youtube.com/watch?v='.$video; @endphp
            <div class="{{ $side === 'left' ? 'lg:order-first' : '' }}">
                @if ($consent)
                    @include('tools.embed', ['service' => 'youtube', 'url' => 'https://www.youtube-nocookie.com/embed/'.$video, 'link' => $watch, 'title' => $title ?: 'YouTube', 'picture' => $picture] + $consent)
                @else
                    <x-ui.watch :$video :$picture />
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
    </x-ui.section>
@endif
