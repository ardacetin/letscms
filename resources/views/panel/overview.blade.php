@extends('panel.layout', ['title' => 'Özet', 'lead' => null])

@section('panel')
    <p class="pnl-actions">
        <a class="pnl-button" href="{{ url('/') }}" target="_blank" rel="noopener">Siteyi aç</a>
        @if ($drafts !== [])<a class="pnl-button" href="{{ route('twill.onizleme.cerceve') }}" target="_blank" rel="noopener">Taslakları önizle</a>@endif
    </p>

    @if ($drafts !== [])
        <section class="pnl-section" aria-labelledby="bekleyen">
            <h2 id="bekleyen">Yayımlanmayı bekleyen ayarlar</h2>
            <ul class="pnl-problems">
                @foreach ($drafts as $key => $section)
                    <li><span>{{ $section->title() }}</span> <a href="{{ route('twill.ayar.yayin', $key) }}">Değişiklikleri incele</a></li>
                @endforeach
            </ul>
        </section>
    @endif
    @if ($reviewNeeded)
        <p class="pnl-note pnl-note--warn">Çerez kategorileri, hukuki dayanaklar, süreler ve aydınlatma metinleri bu site için henüz gözden geçirilmedi. <a href="{{ route('twill.ayar.edit', 'gizlilik') }}">Çerez tercihlerini aç</a></p>
    @endif

    @foreach ($groups as $title => $rows)
        <section class="pnl-section" aria-labelledby="ozet-{{ $loop->index }}">
            <h2 id="ozet-{{ $loop->index }}">{{ $title }}</h2>
            <ul class="pnl-status">
                @foreach ($rows as [$label, $value, $url])
                    <li><a href="{{ $url }}">{{ $label }}</a> <span>{{ $value }}</span></li>
                @endforeach
            </ul>
        </section>
    @endforeach

    @if ($log->isNotEmpty())
        <section class="pnl-section" aria-labelledby="son">
            <h2 id="son">Son ayar işlemleri</h2>
            @include('panel.log')
        </section>
    @endif
    <p class="pnl-section pnl-muted">Uygulama sürümü: {{ $release }}</p>
@endsection
