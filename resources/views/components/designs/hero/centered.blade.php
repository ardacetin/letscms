@php [$first, $second] = array_pad(array_slice($hero->gallery, 0, 2), 2, null); @endphp
<section class="hero overflow-hidden bg-tint">
    <div class="wrap grid gap-x-grid gap-y-14 pt-section max-lg:grid-cols-[5fr_4fr] {{ $first ? 'lg:max-w-none lg:grid-cols-[minmax(0,1fr)_minmax(0,46rem)_minmax(0,1fr)]' : 'pb-section max-lg:grid-cols-1!' }}">
        <div class="col-span-full text-center lg:col-span-1 {{ $first ? 'lg:col-start-2 lg:row-start-1 lg:pb-section' : 'mx-auto max-w-[46rem]' }}">
            <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()">{{ $hero->title }}</x-ui.heading>
            @if ($hero->text !== '')
                <p class="mx-auto mt-7 max-w-[48ch] text-lead">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-9"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
            @endif
        </div>
        @if ($first)
            {{-- İki görsel bilerek farklı boydadır: biri alt kenara oturur, diğeri havada durur. --}}
            <x-picture :image="$first" sizes="(min-width: 64rem) 24rem, 50vw" eager class="aspect-3/4 self-end rounded-b-none! lg:col-start-1 lg:row-start-1 {{ $second ? '' : 'max-lg:col-span-full max-lg:aspect-3/2' }}" />
        @endif
        @if ($second)
            <x-picture :image="$second" sizes="(min-width: 64rem) 24rem, 50vw" eager class="aspect-square self-start lg:col-start-3 lg:row-start-1" />
        @endif
    </div>
</section>
