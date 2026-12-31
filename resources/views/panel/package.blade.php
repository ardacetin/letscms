@extends('panel.layout', ['title' => __('Ayar paketi'), 'lead' => __('Görünüm, araç ve metin ayarlarını başka bir kurulumda yeniden kullanmak için. Site adı, iletişim bilgileri, servis kimlikleri, parolalar, görseller, sayfalar ve ziyaretçi kayıtları pakete girmez.')])

@section('panel')
    @if ($result === null)
        <section class="pnl-section" aria-labelledby="indir">
            <h2 id="indir">{{ __('Paketi indir') }}</h2>
            <p>{{ __('Yayındaki ayarlar indirilir; taslaklar dahil değildir.') }}</p>
            <p class="pnl-actions"><a class="pnl-button" href="{{ route('twill.paket.export') }}">{{ __('Ayar paketini indir') }}</a></p>
        </section>
        <section class="pnl-section" aria-labelledby="yukle">
            <h2 id="yukle">{{ __('Paket yükle') }}</h2>
            <form method="post" action="{{ route('twill.paket.inspect') }}" enctype="multipart/form-data" class="pnl-form">
                @csrf
                <label for="paket">{{ __('Paket dosyası') }}</label>
                <input id="paket" type="file" name="paket" accept="application/json,.json" required>
                <button class="pnl-button">{{ __('Değişiklikleri göster') }}</button>
                <p class="pnl-muted">{{ __('Bu adım hiçbir ayarı değiştirmez.') }}</p>
            </form>
        </section>
    @else
        @foreach ($result['warnings'] as $warning)<p class="pnl-note pnl-note--warn">{{ $warning }}</p>@endforeach
        @if ($result['sections'] === [])
            <p class="pnl-note">{{ __('Paketteki ayarlar bu sitedekilerle aynı.') }}</p>
        @else
            <form method="post" action="{{ route('twill.paket.import') }}">
                @csrf
                @foreach ($result['sections'] as $key => $section)
                    <section class="pnl-section">
                        <h2><label class="pnl-check"><input type="checkbox" name="bolumler[]" value="{{ $key }}" checked> {{ $titles[$key] }}</label></h2>
                        @include('panel.changes', ['changes' => $section['changes'], 'from' => __('Bu sitede'), 'to' => __('Pakette')])
                    </section>
                @endforeach
                <p class="pnl-actions"><button class="pnl-button pnl-button--main">{{ __('Seçilenleri taslağa al') }}</button> <span class="pnl-muted">{{ __('Site, taslakları yayımlayana kadar değişmez.') }}</span></p>
            </form>
        @endif
        <p><a href="{{ route('twill.paket.index') }}">{{ __('Vazgeç') }}</a></p>
    @endif
@endsection
