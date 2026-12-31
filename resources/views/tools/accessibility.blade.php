@php
    $tool = $tools->button('erisilebilirlik');
    $switches = ['satir' => 'line', 'harf' => 'letter', 'yazi' => 'font', 'kontrast' => 'contrast', 'baglanti' => 'links', 'odak' => 'focus', 'hareket' => 'motion', 'kayan' => 'pause'];
@endphp
<dialog id="erisilebilirlik-penceresi" class="tool-dialog a11y" data-theme="{{ $tool['theme'] }}" aria-labelledby="erisim-baslik" data-a11y
        data-store="{{ $tool['store'] }}" data-days="{{ $tool['days'] }}" data-controls="{{ implode(' ', $tool['controls']) }}"
        data-on="{{ __('site.accessibility.on') }}" data-off="{{ __('site.accessibility.off') }}" data-size="{{ __('site.accessibility.size_now') }}" data-reset-done="{{ __('site.accessibility.reset_done') }}">
    <div class="tool-dialog-head">
        <h2 id="erisim-baslik" tabindex="-1" autofocus>{{ $tool['title'] }}</h2>
        <button type="button" class="tool-dialog-close" data-close aria-label="{{ __('site.close') }}">@include('tools.icon', ['name' => 'kapat'])</button>
    </div>
    @if ($tool['text'] !== '')<p>{{ $tool['text'] }}</p>@endif
    @if (in_array('metin', $tool['controls'], true))
        <div class="a11y-size" role="group" aria-labelledby="erisim-boyut">
            <span id="erisim-boyut">{{ __('site.accessibility.size') }}</span>
            <span class="a11y-steps">
                <button type="button" data-step="-1" aria-label="{{ __('site.accessibility.smaller') }}"><span aria-hidden="true">A−</span></button>
                <output data-size-value>%100</output>
                <button type="button" data-step="1" aria-label="{{ __('site.accessibility.larger') }}"><span aria-hidden="true">A+</span></button>
            </span>
            <button type="button" class="a11y-plain" data-step="0">{{ __('site.accessibility.original') }}</button>
        </div>
    @endif
    <ul class="a11y-list">
        @foreach ($switches as $key => $text)
            @continue(! in_array($key, $tool['controls'], true))
            <li><button type="button" role="switch" aria-checked="false" data-switch="{{ $key }}"><span>{{ __('site.accessibility.'.$text) }}</span><span class="a11y-knob" aria-hidden="true"></span></button>
                @if ($key === 'hareket')<p class="a11y-note" data-system-motion hidden>{{ __('site.accessibility.motion_system') }}</p>@endif</li>
        @endforeach
    </ul>
    <button type="button" class="a11y-plain" data-reset>{{ __('site.accessibility.reset') }}</button>
    <p class="tool-status" role="status" data-status></p>
</dialog>
