@extends('panel.layout', ['title' => __('Özet'), 'lead' => null])

@section('panel')
    <p class="pnl-actions">
        <a class="pnl-button" href="{{ url('/') }}" target="_blank" rel="noopener">{{ __('Siteyi aç') }}</a>
        @if ($drafts !== [])<a class="pnl-button" href="{{ route('twill.onizleme.cerceve') }}" target="_blank" rel="noopener">{{ __('Taslakları önizle') }}</a>@endif
    </p>

    @if ($drafts !== [])
        <section class="pnl-section" aria-labelledby="bekleyen">
            <h2 id="bekleyen">{{ __('Yayımlanmayı bekleyen ayarlar') }}</h2>
            <ul class="pnl-problems">
                @foreach ($drafts as $key => $section)
                    <li><span>{{ $section->title() }}</span> <a href="{{ route('twill.ayar.yayin', $key) }}">{{ __('Değişiklikleri incele') }}</a></li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($unsent > 0)
        <p class="pnl-note pnl-note--stop">{{ __(':count form yanıtının bildirim e-postası gönderilemedi. Yanıtlar panelde duruyor; e-posta ayarını kontrol edin.', ['count' => $unsent]) }} <a href="{{ route('twill.yanitlar.index', ['yeni' => 1]) }}">{{ __('Yanıtları aç') }}</a></p>
    @endif
    @if ($reviewNeeded)
        <p class="pnl-note pnl-note--warn">{{ __('Çerez kategorileri, hukuki dayanaklar, süreler ve aydınlatma metinleri bu site için henüz gözden geçirilmedi.') }} <a href="{{ route('twill.ayar.edit', 'gizlilik') }}">{{ __('Çerez tercihlerini aç') }}</a></p>
    @endif

    @foreach ($groups as $title => $rows)
        <section class="pnl-section" aria-labelledby="ozet-{{ $loop->index }}">
            <h2 id="ozet-{{ $loop->index }}">{{ __($title) }}</h2>
            <ul class="pnl-status">
                @foreach ($rows as [$label, $value, $url])
                    <li><a href="{{ $url }}">{{ $label }}</a> <span>{{ $value }}</span></li>
                @endforeach
            </ul>
        </section>
    @endforeach

    @if ($log->isNotEmpty())
        <section class="pnl-section" aria-labelledby="son">
            <h2 id="son">{{ __('Son ayar işlemleri') }}</h2>
            @include('panel.log')
        </section>
    @endif
    <p class="pnl-section pnl-muted">{{ __('Uygulama sürümü: :release', ['release' => __($release)]) }}</p>
@endsection
