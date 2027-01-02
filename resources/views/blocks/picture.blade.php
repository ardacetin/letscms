@if ($picture)
    @php
        $labelled = ($link['label'] ?? '') !== '';
        $over = $title !== '' || $text !== '' || $labelled;
        $full = $width === 'tam';
        $limits = ['genis' => 'mx-auto', 'orta' => 'mx-auto max-w-3xl', 'kucuk' => 'mx-auto max-w-xs', 'tam' => ''];
        $sizes = ['tam' => '100vw', 'genis' => '(min-width: 80rem) 75rem, 92vw', 'orta' => '(min-width: 48rem) 48rem, 92vw', 'kucuk' => '20rem'][$width];
        $url = $labelled ? null : ($link['url'] ?? null);
    @endphp
    <x-ui.section :section="$section ?? null" as="div" :wrap="$full ? 'picture-full' : 'wrap'">
        <figure class="{{ $limits[$width] }}">
            @if ($over)
                <div @class(['picture-over', 'rounded-media' => ! $full])>
                    <x-picture :image="$picture" :$sizes />
                    <div class="wrap picture-text">
                        @if ($title !== '')<x-ui.heading :as="$heading ?? 'h2'" size="type-title" class="max-w-[22ch]">{{ $title }}</x-ui.heading>@endif
                        @if ($text !== '')<p class="mt-4 max-w-prose whitespace-pre-line text-lg">{{ $text }}</p>@endif
                        @if ($labelled)<p class="mt-7"><x-ui.button :href="$link['url']" tone="paper">{{ $link['label'] }}</x-ui.button></p>@endif
                    </div>
                </div>
            @else
                @if ($url)<a class="block" href="{{ $url }}" @if ($picture['alt'] === '') aria-label="{{ $url }}" @endif>@endif
                <x-picture :image="$picture" :$sizes @class(['mx-auto' => ! $full, 'rounded-none!' => $full, 'bg-transparent']) :style="$full ? null : 'max-width: min(100%, '.$picture['width'].'px)'" />
                @if ($url)</a>@endif
            @endif
            @if ($picture['caption'])
                <figcaption @class(['mt-3 text-sm text-muted', 'wrap' => $full])>{{ $picture['caption'] }}</figcaption>
            @endif
        </figure>
    </x-ui.section>
@endif
