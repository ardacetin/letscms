@extends('panel.layout', ['title' => __('Yedekler'), 'lead' => __('Sayfalar, haberler, formlar, yönlendirmeler, bütün site ayarları ve medya. Kullanıcı hesapları, parolalar, servis anahtarları, API anahtarları, form yanıtları ve ziyaretçi kayıtları yedeğe girmez ve geri yüklemede değişmez.')])

@section('panel')
    @php $size = fn (int $bytes) => Illuminate\Support\Number::fileSize($bytes, maxPrecision: 1); @endphp
    @if ($problem)<p class="pnl-note pnl-note--stop" role="alert">{{ __('Son otomatik yedek alınamadı:') }} {{ $problem }}</p>@endif

    <section class="pnl-section" aria-labelledby="al">
        <h2 id="al">{{ __('Şimdi yedek al') }}</h2>
        <form method="post" action="{{ route('twill.yedekler.store') }}" class="pnl-form">
            @csrf
            <label class="pnl-check"><input type="checkbox" name="medya" value="1" checked> <span>{{ __('Medya dosyalarını da ekle (:size)', ['size' => $size($mediaSize)]) }}</span></label>
            <button class="pnl-button pnl-button--main">{{ __('Yedek al') }}</button>
            <span class="pnl-muted">{{ __('Medya büyükse birkaç dakika sürebilir. Sayfa yenilenene kadar bekleyin.') }}</span>
        </form>
        <p><a href="{{ route('twill.ayar.edit', 'yedekleme') }}">{{ __('Otomatik yedeği ayarla') }}</a></p>
    </section>

    <section class="pnl-section" aria-labelledby="liste">
        <h2 id="liste">{{ __('Alınan yedekler') }}</h2>
        @if ($backups === [])
            <p class="pnl-note">{{ __('Henüz yedek yok.') }}</p>
        @else
            <table class="pnl-table">
                <thead><tr><th scope="col">{{ __('Tarih') }}</th><th scope="col">{{ __('Nasıl alındı') }}</th><th scope="col">{{ __('İçerik') }}</th><th scope="col">{{ __('Boyut') }}</th><th scope="col"><span class="pnl-hidden">{{ __('İşlem') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($backups as $name => $backup)
                        @php $label = is_string($backup) ? $name : App\Support\SiteTime::local($backup->date())->translatedFormat('j F Y H:i'); @endphp
                        <tr>
                            <th scope="row">{{ $label }}</th>
                            @if (is_string($backup))
                                <td colspan="2">{{ $backup }}</td>
                            @else
                                <td data-label="{{ __('Nasıl alındı') }}">{{ __(App\Backup\Backups::REASONS[Str::afterLast($name, '-')] ?? App\Backup\Backups::REASONS[$backup->reason()]) }}</td>
                                <td data-label="{{ __('İçerik') }}">{{ __(':pages sayfa, :articles haber', ['pages' => $backup->rows('pages'), 'articles' => $backup->rows('articles')]) }}{{ $backup->hasMedia() ? '' : ', '.__('medyasız') }}</td>
                            @endif
                            <td data-label="{{ __('Boyut') }}">{{ $size((int) filesize($path($name))) }}</td>
                            <td>
                                <div class="pnl-actions">
                                    <a class="pnl-button" href="{{ route('twill.yedekler.download', $name) }}" aria-label="{{ __(':name yedeğini indir', ['name' => $label]) }}">{{ __('İndir') }}</a>
                                    @if (! is_string($backup))<a class="pnl-button" href="{{ route('twill.yedekler.confirm', $name) }}" aria-label="{{ __(':name yedeğini geri yükle', ['name' => $label]) }}">{{ __('Geri yükle') }}</a>@endif
                                    <x-panel-confirm :label="__('Sil')" :text="__('Yedek dosyası silinir ve geri getirilemez.')" :name="__(':name yedeğini sil', ['name' => $label])"><form method="post" action="{{ route('twill.yedekler.destroy', $name) }}">@csrf @method('delete')<button class="pnl-button pnl-button--danger">{{ __('Yedeği sil') }}</button></form></x-panel-confirm>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="pnl-muted">{{ __('Yedekler sitenin kendi sunucusunda durur. Sunucu kaybına karşı düzenli olarak indirin.') }}</p>
        @endif
    </section>

    <section class="pnl-section" aria-labelledby="yukle">
        <h2 id="yukle">{{ __('Bilgisayardan yedek yükle') }}</h2>
        <form method="post" action="{{ route('twill.yedekler.upload') }}" enctype="multipart/form-data" class="pnl-form">
            @csrf
            <label for="yedek">{{ __('Yedek dosyası') }}</label>
            <input id="yedek" type="file" name="yedek" accept=".zip,application/zip" required aria-describedby="yedek-not">
            <span id="yedek-not" class="pnl-muted">{{ __('En çok :size. Daha büyük dosyayı hosting dosya yöneticisiyle :directory dizinine koyun; listede görünür. Yalnızca bu kurulumda alınmış yedekler açılır.', ['size' => $size($uploadLimit), 'directory' => 'storage/app/private/yedekler']) }}</span>
            <button class="pnl-button">{{ __('Listeye ekle') }}</button>
        </form>
    </section>

    <section class="pnl-section" aria-labelledby="sifirla">
        <h2 id="sifirla">{{ __('Siteyi sıfırla') }}</h2>
        <p>{{ __('Bütün içeriği, medyayı ve ayarları siler. Önce yedek alınır, üç kez onay istenir.') }}</p>
        <p class="pnl-actions"><a class="pnl-button pnl-button--quiet" href="{{ route('twill.sifirla.show') }}">{{ __('Siteyi sıfırla') }}</a></p>
    </section>
@endsection
