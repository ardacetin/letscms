{{-- Yatay menü. Alt bağlantısı olan başlık küçük bir liste açar; sağ kenardaki menüde align="end" son iki listeyi içeri açar.
    Uzun liste ekrandan taşmasın diye başlık satırı genişliğinde, sütunlu bir panele yayılır; satır "relative" olmalıdır. --}}
@props(['items', 'gap' => 'gap-x-8', 'align' => 'start'])
<ul {{ $attributes->class(['flex flex-wrap items-center', $gap]) }}>
    @foreach ($items as $item)
        <li>
            @if ($item['children'])
                @php $wide = count($item['children']) > 8; @endphp
                <details class="nav-drop {{ $wide ? '' : 'relative' }}" data-dropdown>
                    <summary class="nav-link">{{ $item['label'] }}<x-ui.icon name="chevron" class="size-4!" /></summary>
                    <ul class="absolute top-full z-40 border border-line bg-paper text-ink shadow-[0_1.5rem_3rem_-1.5rem_rgb(0_0_0/.35)] {{ match (true) {
                        $wide => 'inset-x-0 max-h-[calc(100svh-9rem)] columns-3 gap-4 overflow-y-auto p-5 text-base font-normal xl:columns-4',
                        $align === 'end' && $loop->remaining < 2 => 'end-0 w-64 p-2',
                        default => 'start-0 w-64 p-2',
                    } }}">
                        @foreach ([$item, ...$item['children']] as $child)
                            <li class="break-inside-avoid"><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif
                                   class="block px-3 no-underline {{ $wide ? 'py-1.5 leading-snug' : 'py-2.5' }} hover:bg-tint aria-[current=page]:font-bold">{{ $child['label'] }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @else
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif class="nav-link">{{ $item['label'] }}</a>
            @endif
        </li>
    @endforeach
</ul>
