@extends('panel.layout', ['title' => __('WordPress\'ten aktar'), 'lead' => __('Bu pencere açıkken sürer. Kapatırsanız iş kaybolmaz; ekranı yeniden açınca kaldığı yerden devam eder.')])

@push('extra_js')
    @vite('resources/panel/wordpress.js')
@endpush

@section('panel')
    <section class="pnl-section" id="aktarim" data-url="{{ route('twill.wordpress.step') }}" data-token="{{ csrf_token() }}"
        data-hata="{{ __('Sunucu yanıt vermedi; yeniden deneniyor.') }}" data-durdu="{{ __('Sunucu art arda yanıt vermedi. Birkaç dakika sonra "Devam et" düğmesine basın.') }}">
        <h2 data-asama role="status">{{ $progress['asama'] }}</h2>
        <progress max="100" value="{{ $progress['yuzde'] }}" aria-label="{{ __('İlerleme') }}" data-cubuk></progress>
        <p class="pnl-muted"><span data-ayrinti>{{ $progress['ayrinti'] }}</span></p>
        <p class="pnl-note pnl-note--warn" data-sorun role="alert" hidden></p>
        <div class="pnl-actions">
            <form method="post" action="{{ route('twill.wordpress.step') }}" data-devam>@csrf<button class="pnl-button pnl-button--main">{{ __('Devam et') }}</button></form>
            <form method="post" action="{{ route('twill.wordpress.stop') }}">@csrf @method('delete')<button class="pnl-button pnl-button--quiet">{{ __('Aktarımı bırak') }}</button></form>
        </div>
    </section>
@endsection
