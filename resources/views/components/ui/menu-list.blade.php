{{-- Bütün kademeleri açık gösteren liste: geniş açılır panel, site haritası. --}}
@props(['items', 'link' => 'text-link text-muted'])
<ul {{ $attributes }}>
    @foreach ($items as $item)
        <li>
            <x-ui.menu-link :$item :class="$item['url'] === null ? str_replace('text-link', 'inline-block py-1 font-semibold', $link) : $link" />
            @if ($item['children'])
                <x-ui.menu-list :items="$item['children']" :$link class="mb-2 border-s border-line ps-3" />
            @endif
        </li>
    @endforeach
</ul>
