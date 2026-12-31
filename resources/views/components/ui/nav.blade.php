{{-- Yatay menü. Alt bağlantısı olan başlık küçük bir liste açar; sağ kenardaki menüde align="end" son iki listeyi içeri açar. --}}
@props(['items', 'gap' => 'gap-x-8', 'align' => 'start'])
<ul {{ $attributes->class(['flex flex-wrap items-center', $gap]) }}>
    @foreach ($items as $item)
        <li>
            @if ($item['children'])
                <details class="nav-drop relative" data-dropdown>
                    <summary class="nav-link">{{ $item['label'] }}<x-ui.icon name="chevron" class="size-4!" /></summary>
                    <ul class="absolute top-full z-40 w-64 border border-line bg-paper p-2 text-ink shadow-[0_1.5rem_3rem_-1.5rem_rgb(0_0_0/.35)] {{ $align === 'end' && $loop->remaining < 2 ? 'right-0' : 'left-0' }}">
                        @foreach ([$item, ...$item['children']] as $child)
                            <li><a href="{{ $child['url'] }}" @if ($child['active']) aria-current="page" @endif
                                   class="block px-3 py-2.5 no-underline hover:bg-tint aria-[current=page]:font-bold">{{ $child['label'] }}</a></li>
                        @endforeach
                    </ul>
                </details>
            @else
                <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif class="nav-link">{{ $item['label'] }}</a>
            @endif
        </li>
    @endforeach
</ul>
