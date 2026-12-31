@if ($title !== '' || $html->toHtml() !== '')
    <section class="wrap section-gap grid items-center gap-10 lg:gap-20 {{ $picture ? 'lg:grid-cols-2' : '' }}">
        <div>
            @if ($title !== '')
                <x-ui.heading class="mb-6">{{ $title }}</x-ui.heading>
            @endif
            <div class="prose">{{ $html }}</div>
        </div>
        @if ($picture)
            <figure class="{{ $side === 'left' ? 'lg:order-first' : '' }}">
                <x-picture :image="$picture" sizes="(min-width: 64rem) 36rem, 92vw" class="aspect-4/3" />
                @if ($picture['caption'])
                    <figcaption class="mt-3 text-sm text-muted">{{ $picture['caption'] }}</figcaption>
                @endif
            </figure>
        @endif
    </section>
@endif
