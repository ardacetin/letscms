{{-- Köşe düğmeleri. Dar ekranda ikiden çoksa dock.js hepsini tek bir araç menüsünde toplar. --}}
<div class="docks" data-docks hidden>
    @foreach ($tools->stacks() as $position => $buttons)
        <div class="dock" data-dock="{{ $position }}">
            @foreach ($buttons as $button)
                <div class="dock-item" data-tool="{{ $button['key'] }}" data-mobile="{{ $button['mobile'] }}" data-priority="{{ $button['priority'] }}"
                     style="--x: {{ $button['offset_x'] }}px; --y: {{ $button['offset_y'] }}px; --size: {{ $button['size'] }}px" @if ($button['key'] === 'yukari-don') data-threshold="{{ $button['threshold'] }}" hidden @endif>
                    @if ($button['key'] === 'hizli-iletisim')
                        <div class="dock-panel" id="hizli-iletisim" data-channels hidden>
                            <ul>
                                @foreach ($button['channels'] as $channel)
                                    <li><a href="{{ $channel['url'] }}" @if ($channel['type'] === 'whatsapp') target="_blank" rel="noopener noreferrer" @endif>
                                        @include('tools.icon', ['name' => ['phone' => 'telefon', 'email' => 'zarf', 'whatsapp' => 'konusma'][$channel['type']]])
                                        <span><strong>{{ __('site.tools.'.$channel['type']) }}</strong><bdi dir="ltr">{{ $channel['value'] }}</bdi></span>
                                    </a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <button type="button" class="dock-button" data-tone="{{ $button['tone'] }}" aria-label="{{ $button['name'] }}"
                            @if ($button['key'] === 'hizli-iletisim') aria-expanded="false" aria-controls="hizli-iletisim" data-contact @endif
                            @if ($button['key'] === 'erisilebilirlik') aria-haspopup="dialog" data-open-dialog="erisilebilirlik-penceresi" @endif
                            @if ($button['key'] === 'yukari-don') data-top @endif>
                        @include('tools.icon', ['name' => $button['icon']])
                        @if ($button['label'] !== '')<span class="dock-label">{{ $button['label'] }}</span>@endif
                    </button>
                </div>
            @endforeach
        </div>
    @endforeach
    <div class="dock-menu" data-dock-menu hidden>
        <div class="dock-panel" id="arac-menusu" data-dock-list hidden></div>
        <button type="button" class="dock-button" data-tone="marka" aria-expanded="false" aria-controls="arac-menusu">
            @include('tools.icon', ['name' => 'araclar'])<span class="dock-label">{{ __('site.tools.all') }}</span>
        </button>
    </div>
</div>
