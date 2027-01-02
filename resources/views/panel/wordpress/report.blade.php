@php
    $names = ['page' => __('Sayfa'), 'post' => __('Yazı'), 'attachment' => __('Görsel ve belge'), 'nav_menu_item' => __('Menü bağlantısı'), 'wp_navigation' => __('Gezinme bloğu'), 'wpcf7_contact_form' => __('Form'), 'wpforms' => __('Form'), 'wp_block' => __('Yeniden kullanılan blok')];
    $info = $last->info;
    $links = ['pages' => 'pages.edit', 'articles' => 'articles.edit', 'entries' => 'entries.edit', 'forms' => 'forms.edit'];
    $states = ['aktarildi' => __('Aktarıldı'), 'atlandi' => __('Atlandı'), 'hata' => __('Aktarılamadı')];
@endphp
<section class="pnl-section" aria-labelledby="rapor">
    <h2 id="rapor">{{ __('Son aktarım: :site', ['site' => $last->site]) }}</h2>
    <p class="pnl-muted">{{ App\Support\SiteTime::local($last->finished_at ?? $last->updated_at)->translatedFormat('j F Y H:i') }}</p>
    <table class="pnl-table">
        <thead><tr><th scope="col">{{ __('Tür') }}</th><th scope="col">{{ __('Aktarıldı') }}</th><th scope="col">{{ __('Atlandı') }}</th><th scope="col">{{ __('Aktarılamadı') }}</th></tr></thead>
        <tbody>
            @foreach ($summary as $type => $rows)
                @continue($type === 'wp_block')
                @php $total = fn (string ...$status) => $rows->whereIn('status', $status)->sum('total'); @endphp
                <tr>
                    <th scope="row">{{ $names[$type] ?? $type }}</th>
                    <td data-label="{{ __('Aktarıldı') }}">{{ $total('aktarildi') }}</td>
                    <td data-label="{{ __('Atlandı') }}">{{ $total('atlandi', 'bekliyor', 'acildi') }}</td>
                    <td data-label="{{ __('Aktarılamadı') }}">{{ $total('hata') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <h3>{{ __('Şimdi yapın') }}</h3>
    <ul class="pnl-list">
        @if ($menusLeft)
            <li>{{ __('Menüler aktarılmadı. Aynı XML dosyasını yeniden yükleyip aktarımı başlatın: var olan içerik değişmez, yalnızca eksikler gelir.') }}</li>
        @endif
        @if ($info['menu_yayinda'] ?? false)<li><a href="{{ route('twill.ayar.edit', 'menuler') }}">{{ __('Menüler yayında; bağlantıları ve sırayı denetleyin') }}</a></li>@endif
        @if ($info['menu_taslakta'] ?? false)<li><a href="{{ route('twill.ayar.edit', 'menuler') }}">{{ __('Menüler taslakta; önizleyip yayımlayın') }}</a></li>@endif
        @if ($info['kimlik_taslakta'] ?? false)<li><a href="{{ route('twill.ayar.edit', 'genel') }}">{{ __('Site adı ve kısa tanıtım taslakta; denetleyip yayımlayın') }}</a></li>@endif
        @if ($info['kategori_taslakta'] ?? false)<li><a href="{{ route('twill.ayar.edit', 'icerik') }}">{{ __('Kategoriler yarım kalmış taslağınıza eklendi; yayımlayınca haberlerde görünür') }}</a></li>@endif
        @foreach (array_filter($last->option('turler') ?? [], fn ($target) => App\WordPress\TypeImporter::typeId($target) !== null) as $type => $target)
            <li><a href="{{ route('twill.entries.index', ['tur' => App\WordPress\TypeImporter::typeId($target)]) }}">{{ __('":type" kayıtları kendi içerik türünde; alanlarını ve görünümünü denetleyin', ['type' => $type]) }}</a></li>
        @endforeach
        <li><a href="{{ route('twill.pages.index') }}">{{ __('Sayfaların düzenini gözden geçirin; sayfa oluşturucuyla yapılmış sayfalarda görünüm değişir') }}</a></li>
        <li><a href="{{ route('twill.yedekler.index') }}">{{ __('Sonuç istediğiniz gibi değilse "WordPress aktarımından önce" yedeğini geri yükleyin') }}</a></li>
    </ul>

    <h3>{{ __('Tasarımı eski siteden yeniden al') }}</h3>
    <p>{{ __('Sayfaların, haberlerin ve içerik türü kayıtlarının metin ve görsel düzeni eski sitedeki hâliyle yeniden kurulur. Başlık, adres, menü ve yayın durumu değişmez; panelde düzenlediğiniz sayfalara dokunulmaz. Önce yedek alınır. Eski sitenin açık olması gerekir.') }}</p>
    @if ($info['sorun'] ?? null)<p class="pnl-note pnl-note--warn" role="alert">{{ $info['sorun'] }}</p>@endif
    @if (isset($info['sayac']['yenilenen']) || isset($info['sayac']['yenilenmedi']))<p class="pnl-note">{{ __('Son yenilemede :done sayfa yenilendi, :left sayfa olduğu gibi kaldı; nedenleri aşağıdaki notlarda.', ['done' => $info['sayac']['yenilenen'] ?? 0, 'left' => $info['sayac']['yenilenmedi'] ?? 0]) }}</p>@endif
    <form method="post" action="{{ route('twill.wordpress.refresh') }}">@csrf<button class="pnl-button">{{ __('Tasarımı yeniden al') }}</button></form>

    <h3>{{ __('Sayılar') }}</h3>
    <ul class="pnl-list">
        <li>{{ __(':count eski adres yeni adrese yönlendirildi.', ['count' => $info['sayac']['yonlendirme'] ?? 0]) }}</li>
        @if ($info['sayac']['tasinan'] ?? 0)<li>{{ __(':count kayıt sayfalardan içerik türüne taşındı; eski hâlleri sayfaların çöp kutusunda.', ['count' => $info['sayac']['tasinan']]) }}</li>@endif
        <li>{{ __(':count kategori eklendi.', ['count' => $info['sayac']['kategori'] ?? 0]) }}</li>
        @if ($info['sayac']['yorum'] ?? 0)<li>{{ __(':count yorum aktarılmadı; sitede yorum özelliği yok.', ['count' => $info['sayac']['yorum']]) }}</li>@endif
        @if ($info['etiket'] ?? 0)<li>{{ __(':count etiket aktarılmadı; etiket sayfaları haber listesine yönlenir.', ['count' => $info['etiket']]) }}</li>@endif
        @if ($info['sayac']['cop'] ?? 0)<li>{{ __(':count çöpteki veya boş kayıt atlandı.', ['count' => $info['sayac']['cop']]) }}</li>@endif
        @if ($info['teknik'] ?? [])<li>{{ __('Atlanan eklenti ve sistem kayıtları: :names', ['names' => collect($info['teknik'])->map(fn ($count, $type) => "$type ($count)")->implode(', ')]) }}</li>@endif
    </ul>

    @if ($notes->total() > 0)
        <h3>{{ __('Kayıt kayıt notlar') }}</h3>
        <table class="pnl-table">
            <thead><tr><th scope="col">{{ __('Kayıt') }}</th><th scope="col">{{ __('Durum') }}</th><th scope="col">{{ __('Not') }}</th></tr></thead>
            <tbody>
                @foreach ($notes as $record)
                    <tr>
                        <th scope="row">@if (isset($links[$record->target_type]))<a href="{{ route('twill.'.$links[$record->target_type], $record->target_id) }}">{{ $record->title ?: $record->source }}</a>@else{{ $record->title ?: $record->source }}@endif
                            <br><span class="pnl-muted">{{ $names[$record->type] ?? $record->type }}</span></th>
                        <td data-label="{{ __('Durum') }}">{{ $states[$record->status] ?? __('Yarım kaldı') }}</td>
                        <td data-label="{{ __('Not') }}">{!! nl2br(e($record->note), false) !!}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $notes->links('panel.pagination') }}
    @endif
</section>
