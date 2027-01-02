{{-- Dikey menünün alt kademeleri; her başlık kendi altını açar. Bulunulan sayfanın dalı açık gelir. --}}
@props(['items', 'link' => 'text-muted aria-[current=page]:text-ink'])
<ul {{ $attributes }}>
    @foreach ($items as $item)
        <li class="relative">
            @if ($item['children'])
                @if ($item['url'] !== null)
                    <x-ui.menu-link :$item class="block py-2.5 pe-12 aria-[current=page]:font-bold {{ $link }}" />
                @endif
                <details class="nav-drop" @if ($item['open'] ?? false) open @endif>
                    <x-ui.menu-toggle :$item class="{{ $item['url'] === null ? 'flex items-center justify-between gap-3 py-2.5 pe-3.5 '.$link : 'absolute end-0 top-0 grid size-11 place-items-center' }}" />
                    <x-ui.menu-tree :items="$item['children']" :$link class="mb-2 border-s border-line ps-4" />
                </details>
            @else
                <x-ui.menu-link :$item class="block py-2.5 aria-[current=page]:font-bold {{ $link }}" />
            @endif
        </li>
    @endforeach
</ul>
