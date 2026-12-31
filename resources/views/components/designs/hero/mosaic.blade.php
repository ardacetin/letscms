@php
    $images = array_slice($hero->gallery, 0, 5);
    // Dört sütun, üç satır. Metin taşı 2x2; görseller sayıya göre kalan alanı boşluksuz doldurur.
    $tiles = match (count($images)) {
        1 => ['lg:col-span-2 lg:row-span-3'],
        2 => ['lg:col-span-2 lg:row-span-2', 'lg:col-span-4'],
        3 => ['lg:col-span-2', 'lg:col-span-2', 'lg:col-span-4'],
        4 => ['lg:col-span-1 lg:row-span-2', 'lg:col-span-1 lg:row-span-2', 'lg:col-span-3', 'lg:col-span-1'],
        5 => ['lg:col-span-1 lg:row-span-2', 'lg:col-span-1', 'lg:col-span-1 lg:row-span-2', 'lg:col-span-1', 'lg:col-span-2'],
        default => [],
    };
@endphp
<section class="hero bg-paper p-(--mosaic-gap) [--mosaic-gap:clamp(.375rem,1vw,.75rem)]">
    <div class="grid grid-flow-dense grid-cols-2 gap-(--mosaic-gap) {{ $images ? 'lg:grid-cols-4 lg:grid-rows-[repeat(3,minmax(max(15rem,28svh),auto))]' : 'lg:grid-cols-1' }}">
        <div class="col-span-2 flex flex-col justify-between gap-10 bg-brand p-gutter text-on-brand {{ count($images) === 1 ? 'lg:row-span-3' : 'lg:row-span-2' }} {{ $images ? '' : 'min-h-[50svh] lg:col-span-1' }}">
            <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()">{{ $hero->title }}</x-ui.heading>
            <div>
                @if ($hero->text !== '')
                    <p class="max-w-[46ch] text-lead">{{ $hero->text }}</p>
                @endif
                @if ($hero->link)
                    <p class="mt-7"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
                @endif
            </div>
        </div>
        @foreach ($images as $index => $image)
            <x-picture :image="$image" sizes="(min-width: 64rem) 50vw, 100vw" eager
                       class="rounded-none! lg:h-0! lg:min-h-full max-lg:aspect-square {{ $tiles[$index] }} {{ $loop->last && count($images) % 2 ? 'max-lg:col-span-2 max-lg:aspect-video' : '' }}" />
        @endforeach
    </div>
</section>
