@extends('panel.layout', ['title' => $entry->form_title, 'lead' => App\Support\SiteTime::local($entry->created_at)->translatedFormat('j F Y H:i')])

@section('panel')
    <p class="pnl-actions"><a href="{{ route('twill.yanitlar.index', ['form' => $entry->form_id]) }}">{{ __('Yanıt listesine dön') }}</a></p>
    @if (! $entry->mailed)<p class="pnl-note pnl-note--warn">{{ __('Bu yanıtın bildirim e-postası gönderilemedi.') }}</p>@endif
    @if ($answers === null)
        <p class="pnl-note pnl-note--stop">{{ __('Yanıt açılamıyor: sunucudaki APP_KEY, yanıt geldikten sonra değişmiş. Eski anahtarı .env dosyasındaki APP_PREVIOUS_KEYS değerine ekleyin.') }}</p>
    @else
        <table class="pnl-table">
            <thead class="pnl-hidden"><tr><th scope="col">{{ __('Soru') }}</th><th scope="col">{{ __('Yanıt') }}</th></tr></thead>
            <tbody>
                @foreach ($answers as $answer)<tr><th scope="row">{{ $answer['label'] }}</th><td>{{ $answer['value'] === '' ? __('Boş bırakıldı') : $answer['value'] }}</td></tr>@endforeach
                <tr><th scope="row">{{ __('Yazıldığı dil') }}</th><td>{{ trans('site.language_name', [], $entry->locale) }}</td></tr>
            </tbody>
        </table>
        @if ($entry->files() !== [])
            <section class="pnl-section" aria-labelledby="dosyalar">
                <h2 id="dosyalar">{{ __('Dosyalar') }}</h2>
                <p class="pnl-note pnl-note--warn">{{ __('Dosyaları ziyaretçi yükledi ve virüs taramasından geçmedi. Tanımadığınız göndericinin dosyasını açmayın.') }}</p>
                <ul class="pnl-problems">
                    @foreach ($entry->files() as $index => $file)
                        <li><span>{{ $file['name'] }}</span>
                            @if ($file['file'] === null)<span class="pnl-muted">{{ __('Panelde saklanmadı; bildirim e-postasının ekinde.') }}</span>
                            @else<a class="pnl-button" href="{{ route('twill.yanitlar.file', [$entry, $index]) }}" aria-label="{{ __(':name dosyasını indir', ['name' => $file['name']]) }}">{{ __('İndir') }}</a>@endif</li>
                    @endforeach
                </ul>
            </section>
        @endif
        @if ($email !== '')<p class="pnl-actions pnl-section"><a class="pnl-button pnl-button--main" href="mailto:{{ rawurlencode($email) }}?subject={{ rawurlencode($entry->form_title) }}">{{ __('E-postayla yanıtla') }}</a></p>@endif
    @endif
    @can('panel', [App\Enums\PanelArea::Entries, App\Enums\PanelAction::Edit])
        <form method="post" action="{{ route('twill.yanitlar.destroy', ['form' => $entry->form_id]) }}" class="pnl-form pnl-section">
            @csrf @method('delete')
            <input type="hidden" name="yanit[]" value="{{ $entry->id }}">
            <label class="pnl-check"><input type="checkbox" name="onay" value="1" required> <span>{{ __('Silinen yanıtların ve dosyaların geri gelmeyeceğini anladım.') }}</span></label>
            <button class="pnl-button pnl-button--quiet">{{ __('Yanıtı sil') }}</button>
        </form>
    @endcan
@endsection
