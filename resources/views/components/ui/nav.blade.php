{{-- Yatay menü. Alt bağlantısı olan başlık küçük bir liste açar; sağ kenardaki menüde align="end" son iki listeyi içeri açar.
    Uzun liste ekrandan taşmasın diye başlık satırı genişliğinde, sütunlu bir panele yayılır; satır "relative" olmalıdır. --}}
@props(['items', 'gap' => 'gap-x-8', 'align' => 'start'])
<ul {{ $attributes->class(['flex flex-wrap items-center', $gap]) }}>
    @foreach ($items as $item)
        @php
            $wide = count($item['children']) > 8;
            $below = collect($item['children'])->flatMap(fn (array $child) => $child['children']);
            $levels = $below->isEmpty() ? 1 : ($below->contains(fn (array $child) => $child['children'] !== []) ? 3 : 2);
        @endphp
        <li class="flex items-center {{ $item['children'] && ! $wide ? 'relative' : '' }}" @if ($item['children']) data-hover @endif>
            @if ($item['url'] !== null || ! $item['children'])
                <x-ui.menu-link :$item class="nav-link" />
            @endif
            @if ($item['children'])
                <details class="nav-drop" data-dropdown @if ($levels > 1 && ! $wide) data-levels="{{ $levels }}" @endif>
                    <x-ui.menu-toggle :$item class="nav-link {{ $item['url'] === null ? '' : 'min-w-8 justify-center' }}" />
                    @if ($wide)
                        <ul class="nav-panel inset-x-0 max-h-[calc(100svh-9rem)] columns-3 gap-4 overflow-y-auto p-5 xl:columns-4">
                            @foreach ($item['children'] as $child)
                                <li class="break-inside-avoid">
                                    <x-ui.menu-link :item="$child" class="block px-3 py-1.5 leading-snug hover:bg-tint aria-[current=page]:font-bold" />
                                    @if ($child['children'])
                                        <x-ui.menu-list :items="$child['children']" class="mx-3 mb-2 border-s border-line ps-3" />
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @else
                        <ul class="nav-panel w-64 p-2 {{ $align === 'end' && $loop->remaining < 2 ? 'end-0' : 'start-0' }}"><x-ui.menu-branch :items="$item['children']" /></ul>
                    @endif
                </details>
            @endif
        </li>
    @endforeach
</ul>
