{{-- Sol sütunun ve dar ekran menüsünün ortak listesi. $every: bütün alt sayfalar açık gelir. --}}
@foreach (app(App\Panel\Navigation::class)->groups as $title => $links)
    @if ($title !== '')<h2 class="menu__grup" id="{{ $item }}-{{ $loop->index }}">{{ $title }}</h2>@endif
    <ul class="header__items" @if ($title !== '') aria-labelledby="{{ $item }}-{{ $loop->index }}" @endif>
        @foreach ($links as $link)
            @php
                $data = $link->render()->getData();
                $children = $every || $data['is_active'] ? array_map(fn ($child) => $child->render()->getData(), $link->getChildren()) : [];
            @endphp
            <li @class([$item, 's--on' => $data['is_active'], 's--open' => $children !== []])>
                <a href="{{ $data['href'] }}" {{ implode(' ', array_filter([...$data['attributes'], $data['target_blank'] ? 'target=_blank rel=noopener' : null])) }}@if ($data['is_active'] && $children === []) aria-current="page"@endif>{{ $data['title'] }}</a>
                @if ($children !== [])
                    <ul class="header__sub">
                        @foreach ($children as $child)
                            <li><a href="{{ $child['href'] }}"@if ($child['is_active']) aria-current="page"@endif>{{ $child['title'] }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
@endforeach
