@extends('panel.layout', ['title' => __('Özet'), 'lead' => null])

@section('panel')
    <p class="pnl-actions">
        @if ($adds)
            <a class="pnl-button pnl-button--main" href="{{ route('twill.pages.index', ['openCreate' => 1]) }}">{{ __('Sayfa ekle') }}</a>
            <a class="pnl-button" href="{{ route('twill.articles.index', ['openCreate' => 1]) }}">{{ __('Haber ekle') }}</a>
        @endif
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
    @if ($mailMissing)
        <p class="pnl-note pnl-note--warn">{{ __('Site şu an e-posta gönderemiyor: gönderim hesabı tanımlı değil. Form bildirimleri ve "parolamı unuttum" iletileri gitmez.') }} <a href="{{ route('twill.ayar.edit', 'eposta') }}">{{ __('E-posta hesabını tanımla') }}</a></p>
    @endif
    @if ($uploadLimit)
        <p class="pnl-note pnl-note--warn">{{ __('Sunucu en çok :size MB dosya kabul ediyor; büyük fotoğraflar yüklenemez. Hosting panelindeki PHP ayarlarında upload_max_filesize ve post_max_size değerlerini 64M yapın.', ['size' => $uploadLimit]) }}</p>
    @endif
    @if ($reviewNeeded)
        <p class="pnl-note pnl-note--warn">{{ __('Çerez kategorileri, hukuki dayanaklar, süreler ve aydınlatma metinleri bu site için henüz gözden geçirilmedi.') }} <a href="{{ route('twill.ayar.edit', 'gizlilik') }}">{{ __('Çerez tercihlerini aç') }}</a></p>
    @endif

    @if ($recent !== [])
        <section class="pnl-section" aria-labelledby="son-icerik">
            <h2 id="son-icerik">{{ __('Kaldığınız yerden devam edin') }}</h2>
            <ul class="pnl-recent">
                @foreach ($recent as $item)
                    <li>
                        <a href="{{ $item['url'] }}">{{ $item['title'] }}</a>
                        <span>{{ $item['kind'] }}@unless ($item['live']), {{ __('taslak') }}@endunless</span>
                        <time datetime="{{ $item['at']->toIso8601String() }}">{{ App\Support\SiteTime::local($item['at'])->diffForHumans() }}</time>
                    </li>
                @endforeach
            </ul>
        </section>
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
