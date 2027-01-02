@extends('panel.layout', ['title' => __('Form yanıtları'), 'lead' => __('Ziyaretçilerin formlara yazdıkları. Yanıtlar şifreli saklanır.')])

@section('panel')
    @php $filter = array_filter(['form' => $form, 'yeni' => $unread ? 1 : null]); @endphp
    <p>{{ $options['store'] ? ($options['forever'] ? __('Yanıtlar siz silene kadar saklanıyor.') : __('Yanıtlar :days gün saklanıyor.', ['days' => $options['days']])) : __('Yeni yanıtlar panelde saklanmıyor, yalnızca e-postayla gidiyor.') }} <a href="{{ route('twill.ayar.edit', 'form-yanitlari') }}">{{ __('Saklama ayarını aç') }}</a></p>
    <form method="get" class="pnl-form pnl-section">
        <label for="form">{{ __('Form') }}</label>
        <select id="form" name="form">
            <option value="">{{ __('Bütün formlar') }}</option>
            @foreach ($forms as $id => $title)<option value="{{ $id }}" @selected($id === $form)>{{ $title }}</option>@endforeach
        </select>
        <label class="pnl-check"><input type="checkbox" name="yeni" value="1" @checked($unread)> <span>{{ __('Yalnızca okunmamış yanıtlar') }}</span></label>
        <button class="pnl-button">{{ __('Süz') }}</button>
    </form>
    @if ($entries->isEmpty())
        <p class="pnl-note">{{ $filter === [] ? __('Henüz yanıt yok.') : __('Bu seçime uyan yanıt yok.') }}</p>
    @else
        <p class="pnl-actions"><a class="pnl-button" href="{{ route('twill.yanitlar.export', $filter) }}">{{ __(':count yanıtı CSV olarak indir', ['count' => $entries->total()]) }}</a></p>
        <form method="post" action="{{ route('twill.yanitlar.destroy', $filter) }}">
            @csrf @method('delete')
            <input type="hidden" name="son" value="{{ $last }}">
            @php $deletes = auth('twill_users')->user()->can('panel', [App\Enums\PanelArea::Entries, App\Enums\PanelAction::Edit]); @endphp
            <table class="pnl-table">
                <thead><tr>
                    @if ($deletes)<th scope="col"><span class="pnl-hidden">{{ __('Seç') }}</span></th>@endif
                    <th scope="col">{{ __('Gönderen') }}</th><th scope="col">{{ __('Form') }}</th><th scope="col">{{ __('Tarih') }}</th><th scope="col">{{ __('Durum') }}</th>
                </tr></thead>
                <tbody>
                    @foreach ($entries as $entry)
                        @php $sender = $entry->answers() === null ? __('Açılamıyor') : ($entry->sender() ?: __('Yazılmamış')); @endphp
                        <tr>
                            @if ($deletes)<td><input type="checkbox" name="yanit[]" value="{{ $entry->id }}" aria-label="{{ __(':name yanıtını seç', ['name' => $sender]) }}"></td>@endif
                            <th scope="row"><a href="{{ route('twill.yanitlar.show', $entry) }}">{{ $sender }}</a></th>
                            <td data-label="{{ __('Form') }}">{{ $entry->form_title }}</td>
                            <td data-label="{{ __('Tarih') }}">{{ App\Support\SiteTime::local($entry->created_at)->translatedFormat('j F Y H:i') }}</td>
                            <td data-label="{{ __('Durum') }}">{{ collect([$entry->read_at === null ? __('Yeni') : __('Okundu'), $entry->files() === [] ? null : __(':count dosya', ['count' => count($entry->files())]), $entry->mailed ? null : __('e-postası gitmedi')])->filter()->implode(', ') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $entries->links('panel.pagination') }}
            @if ($deletes)
                <section class="pnl-section pnl-form" aria-labelledby="sil">
                    <h2 id="sil">{{ __('Yanıtları sil') }}</h2>
                    <label class="pnl-check"><input type="checkbox" name="hepsi" value="1"> <span>{{ __('Seçtiklerim yerine, bu listedeki :count yanıtın hepsini sil', ['count' => $entries->total()]) }}</span></label>
                    <label class="pnl-check"><input type="checkbox" name="onay" value="1" required> <span>{{ __('Silinen yanıtların ve dosyaların geri gelmeyeceğini anladım.') }}</span></label>
                    <button class="pnl-button pnl-button--quiet">{{ __('Sil') }}</button>
                </section>
            @endif
        </form>
    @endif
@endsection
