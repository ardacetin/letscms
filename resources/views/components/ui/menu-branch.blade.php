{{-- Açılır listenin satırları. Alt kademe yanda açılır; yer yoksa satırın altına iner (site.js karar verir). --}}
@props(['items'])
@foreach ($items as $item)
    <li class="relative" @if ($item['children']) data-hover @endif>
        @if ($item['url'] !== null || ! $item['children'])
            <x-ui.menu-link :$item class="block px-3 py-2.5 leading-snug hover:bg-tint aria-[current=page]:font-bold {{ $item['children'] ? 'pe-12' : '' }}" />
        @endif
        @if ($item['children'])
            <details class="nav-drop" data-dropdown>
                <x-ui.menu-toggle :$item class="hover:bg-tint {{ $item['url'] === null ? 'flex items-center justify-between gap-3 px-3 py-2.5 leading-snug' : 'absolute end-0 top-0 grid size-11 place-items-center' }}" />
                <ul class="nav-sub"><x-ui.menu-branch :items="$item['children']" /></ul>
            </details>
        @endif
    </li>
@endforeach
