{{-- İçerik türü kayıtları: izgara | kart | liste. Bütün kart, kaydın sayfasına giden tek bağlantıdır. --}}
@php
    $columns = ['izgara' => 'grid gap-x-6 gap-y-10 sm:grid-cols-2 lg:grid-cols-3', 'kart' => 'grid gap-x-10 gap-y-14 lg:grid-cols-2', 'liste' => 'border-t border-line'][$layout] ?? '';
@endphp
<ul class="{{ $columns }}">
    @foreach ($cards as $card)
        @php
            $meta = [...$card->categories, ...($card->date ? [$card->date->translatedFormat('j F Y')] : [])];
        @endphp
        <li @class(['group relative min-w-0', 'grid gap-x-10 gap-y-3 border-b border-line py-7 md:grid-cols-[2fr_3fr_auto] md:items-center' => $layout === 'liste'])>
            @if ($card->picture && $layout !== 'liste')
                <div class="mb-5 overflow-hidden rounded-media">
                    <x-picture :image="$card->picture" :sizes="$layout === 'kart' ? '(min-width: 64rem) 36rem, 92vw' : '(min-width: 64rem) 24rem, (min-width: 40rem) 45vw, 92vw'" @class([
                        'motion-safe:transition-transform motion-safe:duration-500 motion-safe:group-hover:scale-[1.03]', $layout === 'kart' ? 'aspect-video' : 'aspect-4/3',
                    ]) />
                </div>
            @endif
            <div class="min-w-0">
                <{{ $heading }} @class(['font-bold leading-snug', 'text-2xl' => $layout !== 'izgara', 'text-xl' => $layout === 'izgara'])>
                    @if ($card->url)
                        <a class="no-underline decoration-2 underline-offset-4 after:absolute after:inset-0 group-hover:underline" href="{{ $card->url }}">{{ $card->title }}</a>
                    @else
                        {{ $card->title }}
                    @endif
                </{{ $heading }}>
                @if ($meta)
                    <p class="mt-1.5 text-sm text-muted">{{ implode(', ', $meta) }}</p>
                @endif
            </div>
            @if (($card->summary !== '' && $layout !== 'izgara') || $card->facts)
                <div class="min-w-0 {{ $layout === 'liste' ? '' : 'mt-3' }}">
                    @if ($card->summary !== '' && $layout !== 'izgara')
                        <p class="max-w-prose text-muted">{{ $card->summary }}</p>
                    @endif
                    @if ($card->facts)
                        <dl @class(['text-sm', 'mt-3' => $card->summary !== '' && $layout !== 'izgara'])>
                            @foreach ($card->facts as $fact)
                                <div class="flex flex-wrap gap-x-2"><dt class="text-muted">{{ $fact['label'] }}</dt><dd class="min-w-0 font-semibold wrap-anywhere">{{ implode(', ', array_column($fact['values'], 'text')) }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                </div>
            @endif
            @if ($card->picture && $layout === 'liste')
                <x-picture :image="$card->picture" sizes="(min-width: 48rem) 11rem, 92vw" class="aspect-4/3 md:col-start-3 md:w-44" />
            @endif
        </li>
    @endforeach
</ul>
