@extends('panel.layout', ['title' => __('Bulunamayan sayfalar (404)'), 'lead' => __('Ziyaretçilerin açmaya çalışıp bulamadığı adresler. Doğru sayfayı seçip yönlendirin; adres hemen çalışır. Ziyaretçinin kimliği, IP adresi veya arama sözcüğü kaydedilmez.')])

@section('panel')
    @if ($open)
        <p class="pnl-muted">{{ __('Kayıt açık. :days gündür istenmeyen adresler listeden düşer.', ['days' => $days]) }} <a href="{{ route('twill.ayar.edit', 'seo') }}">{{ __('Ayarı değiştir') }}</a></p>
    @else
        <p class="pnl-note pnl-note--warn">{{ __('Kayıt kapalı; yeni adresler eklenmiyor.') }} <a href="{{ route('twill.ayar.edit', 'seo') }}">{{ __('Kaydı aç') }}</a></p>
    @endif
    @if ($entries->isEmpty())
        <p class="pnl-note">{{ __('Bulunamayan adres yok.') }}</p>
    @else
        @php $may = auth('twill_users')->user()->can('panel', [App\Enums\PanelArea::Seo, App\Enums\PanelAction::Publish]); @endphp
        <p class="pnl-actions">{{ __('Sırala:') }}
            @if ($often)<a href="{{ route('twill.bulunamayanlar.index') }}">{{ __('En yeni') }}</a>, <strong>{{ __('En çok istenen') }}</strong>
            @else<strong>{{ __('En yeni') }}</strong>, <a href="{{ route('twill.bulunamayanlar.index', ['sirala' => 'cok']) }}">{{ __('En çok istenen') }}</a>@endif</p>
        <datalist id="sayfalar">@foreach ($pages as $path => $title)<option value="{{ $path }}">{{ $title }}</option>@endforeach</datalist>
        <table class="pnl-table pnl-table--wide">
            <thead><tr><th scope="col">{{ __('Adres') }}</th><th scope="col">{{ __('Kaç kez') }}</th><th scope="col">{{ __('Son istek') }}</th><th scope="col">{{ __('Nereden') }}</th>@if ($may)<th scope="col">{{ __('Yönlendir') }}</th><th scope="col"><span class="pnl-hidden">{{ __('İşlem') }}</span></th>@endif</tr></thead>
            <tbody>
                @foreach ($entries as $entry)
                    <tr>
                        <th scope="row">{{ $entry->path }}</th>
                        <td data-label="{{ __('Kaç kez') }}">{{ $entry->hits }}</td>
                        <td data-label="{{ __('Son istek') }}">{{ App\Support\SiteTime::local($entry->last_seen_at)?->translatedFormat('j F Y H:i') }}</td>
                        <td data-label="{{ __('Nereden') }}">{{ $entry->referrer ?? __('Bilinmiyor') }}</td>
                        @if ($may)
                            <td><form method="post" action="{{ route('twill.bulunamayanlar.redirect', $entry->id) }}" class="pnl-inline">@csrf
                                <input name="hedef" list="sayfalar" required maxlength="500" placeholder="/yeni-sayfa" autocomplete="off" aria-label="{{ __(':path için yeni adres', ['path' => $entry->path]) }}">
                                <button class="pnl-button">{{ __('Yönlendir') }}</button></form></td>
                            <td><form method="post" action="{{ route('twill.bulunamayanlar.destroy', $entry->id) }}">@csrf @method('delete')<button class="pnl-button pnl-button--quiet" aria-label="{{ __(':path kaydını sil', ['path' => $entry->path]) }}">{{ __('Sil') }}</button></form></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $entries->links('panel.pagination') }}
        @if ($may)<x-panel-confirm :label="__('Listeyi temizle')" :text="__('Listedeki bütün kayıtlar silinir ve geri getirilemez.')" :name="null"><form method="post" action="{{ route('twill.bulunamayanlar.clear') }}">@csrf @method('delete')<button class="pnl-button pnl-button--danger">{{ __('Bütün kayıtları sil') }}</button></form></x-panel-confirm>@endif
    @endif
@endsection
