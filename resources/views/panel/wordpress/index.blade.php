@extends('panel.layout', ['title' => __('WordPress\'ten aktar'), 'lead' => __('Eski WordPress sitesinin sayfalarını, yazılarını, görsellerini, belgelerini, menülerini, formlarını ve adreslerini bu siteye taşır. Eski siteye dokunmaz.')])

@section('panel')
    @php $size = fn (int $bytes) => Illuminate\Support\Number::fileSize($bytes, maxPrecision: 1); @endphp
    @if ($last)
        @include('panel.wordpress.report')
    @endif

    <section class="pnl-section" aria-labelledby="dosya-baslik">
        <h2 id="dosya-baslik">{{ __('1. Dosyayı yükleyin') }}</h2>
        <ol class="pnl-steps">
            <li>{{ __('WordPress panelinde Araçlar > Dışa aktar ekranını açın, "Tüm içerik" seçip dosyayı indirin.') }}</li>
            <li>{{ __('İnen XML dosyasını buradan yükleyin. Site birden çok dosya verdiyse hepsini ekleyin.') }}</li>
            <li>{{ __('Görseller eski sitenin adresinden alınır; aktarım bitene kadar eski siteyi kapatmayın. Eski site kapalıysa wp-content/uploads dizininin ZIP dosyasını da ekleyin.') }}</li>
        </ol>
        <form method="post" action="{{ route('twill.wordpress.upload') }}" enctype="multipart/form-data" class="pnl-form">
            @csrf
            <label for="dosya">{{ __('XML veya ZIP dosyası') }}</label>
            <input id="dosya" type="file" name="dosya" accept=".xml,.zip" required aria-describedby="dosya-not">
            <span id="dosya-not" class="pnl-muted">{{ __('En çok :size. Daha büyük dosyayı hosting dosya yöneticisiyle :directory dizinine koyun; listede görünür.', ['size' => $size($uploadLimit), 'directory' => 'storage/app/private/wordpress-aktarim']) }}</span>
            <button class="pnl-button">{{ __('Dosyayı ekle') }}</button>
        </form>
    </section>

    @if ($exports !== [] || $archives !== [])
        <section class="pnl-section" aria-labelledby="oku-baslik">
            <h2 id="oku-baslik">{{ __('2. Okuyun ve seçin') }}</h2>
            <ul class="pnl-problems">
                @foreach ($exports + $archives as $name => $bytes)
                    <li><span>{{ $name }} <span class="pnl-muted">{{ $size($bytes) }}, {{ isset($archives[$name]) ? __('medya arşivi') : __('içerik') }}</span></span>
                        <form method="post" action="{{ route('twill.wordpress.forget', $name) }}">@csrf @method('delete')<button class="pnl-button pnl-button--quiet" aria-label="{{ __(':name dosyasını sil', ['name' => $name]) }}">{{ __('Sil') }}</button></form></li>
                @endforeach
            </ul>
            @if ($exports === [])
                <p class="pnl-note">{{ __('Medya arşivi tek başına aktarılamaz; XML dosyasını da ekleyin.') }}</p>
            @else
                <form method="post" action="{{ route('twill.wordpress.read') }}" class="pnl-form">
                    @csrf
                    <button class="pnl-button pnl-button--main">{{ __('Dosyayı oku') }}</button>
                    <span class="pnl-muted">{{ __('Bu adımda siteye bir şey eklenmez. Neyin nereye gideceğini sonraki ekranda seçersiniz.') }}</span>
                </form>
            @endif
        </section>
    @endif

    <section class="pnl-section" aria-labelledby="olmaz">
        <h2 id="olmaz">{{ __('Aktarılamayanlar') }}</h2>
        <p>{{ __('Kullanıcılar ve parolalar, yorumlar, etiketler, bileşenler (widget), tema tasarımı, video ve ses dosyaları, SVG görseller, ürün ve sipariş gibi eklenti verileri taşınmaz. Kaçının atlandığı raporda yazar.') }}</p>
    </section>
@endsection
