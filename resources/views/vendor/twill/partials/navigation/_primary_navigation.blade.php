{{-- Panelin sol sütunu. Açık bölümün sayfaları kendi başlığının altında durur; Twill'in ikinci menü satırına gerek kalmaz. --}}
<nav class="header__nav" aria-label="{{ __('Panel menüsü') }}">
    @foreach ($linkGroups as $links)
        <ul class="header__items">
            @foreach ($links as $link)
                @php
                    $item = $link->render()->getData();
                    $children = $item['is_active'] ? array_map(fn ($child) => $child->render()->getData(), $link->getChildren()) : [];
                @endphp
                <li @class(['header__item', 's--on' => $item['is_active'], 's--open' => $children !== []])>
                    <a href="{{ $item['href'] }}" @foreach ($item['attributes'] as $attribute) {{ $attribute }} @endforeach
                       @if ($item['target_blank']) target="_blank" @endif @if ($item['is_active'] && $children === []) aria-current="page" @endif>{{ $item['title'] }}</a>
                    @if ($children !== [])
                        <ul class="header__sub">
                            @foreach ($children as $child)
                                <li><a href="{{ $child['href'] }}" @foreach ($child['attributes'] as $attribute) {{ $attribute }} @endforeach
                                       @if ($child['is_active']) aria-current="page" @endif>{{ $child['title'] }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    @endforeach
</nav>
