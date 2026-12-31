@php
    $title = $text('title');
    $html = App\Support\RichText::render($text('text'));
    $picture = $picture('text_image');
@endphp
@if ($title !== '' || $html->toHtml() !== '')
    <section class="wrap section-gap grid items-center gap-10 lg:gap-20 {{ $picture ? 'lg:grid-cols-2' : '' }}">
        <div>
            @if ($title !== '')
                <h2 class="mb-6 text-heading font-bold">{{ $title }}</h2>
            @endif
            <div class="prose">{{ $html }}</div>
        </div>
        @if ($picture)
            <figure class="{{ $input('side') === 'left' ? 'lg:order-first' : '' }}">
                <x-picture :image="$picture" sizes="(min-width: 64rem) 36rem, 92vw" class="aspect-4/3" />
                @if ($picture['caption'])
                    <figcaption class="mt-3 text-sm text-muted">{{ $picture['caption'] }}</figcaption>
                @endif
            </figure>
        @endif
    </section>
@endif
