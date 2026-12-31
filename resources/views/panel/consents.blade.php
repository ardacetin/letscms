@extends('panel.layout', ['title' => __('Tercih kayıtları'), 'lead' => __('Ziyaretçilerin çerez kararları. Kayıtta ad, IP adresi veya tarayıcı bilgisi yoktur. Ziyaretçi adına karar eklenemez ve değiştirilemez.')])

@section('panel')
    <ul class="pnl-status">
        @foreach (App\Http\Controllers\Twill\ConsentRecordController::ACTIONS as $action => $label)
            <li>{{ __($label) }}, {{ __('son 30 gün') }} <span>{{ $totals[$action] ?? 0 }}</span></li>
        @endforeach
        <li><a href="{{ route('twill.ayar.edit', 'gizlilik') }}">{{ __('Saklama süresi') }}</a> <span>{{ __(':days gün', ['days' => $days]) }}</span></li>
    </ul>
    <form method="get" class="pnl-form pnl-section">
        <label for="no">{{ __('Tercih numarası') }}</label>
        <input id="no" name="no" value="{{ $number }}" maxlength="36">
        <button class="pnl-button">{{ __('Ara') }}</button>
    </form>
    @if ($records->isEmpty())
        <p class="pnl-note">{{ $number === '' ? __('Henüz kayıt yok.') : __('Bu numarayla kayıt bulunamadı.') }}</p>
    @else
        <table class="pnl-table">
            <thead><tr><th scope="col">{{ __('Zaman') }}</th><th scope="col">{{ __('Karar') }}</th><th scope="col">{{ __('İzin verilen') }}</th><th scope="col">{{ __('Geçerlilik') }}</th><th scope="col">{{ __('Politika') }}</th><th scope="col">{{ __('Numara') }}</th></tr></thead>
            <tbody>
                @foreach ($records as $record)
                    <tr>
                        <td data-label="{{ __('Zaman') }}">{{ App\Support\SiteTime::local($record->decided_at)?->translatedFormat('j F Y H:i') }}</td>
                        <td data-label="{{ __('Karar') }}">{{ __(App\Http\Controllers\Twill\ConsentRecordController::ACTIONS[$record->action] ?? $record->action) }}</td>
                        <td data-label="{{ __('İzin verilen') }}">{{ collect(json_decode($record->categories, true))->map(fn ($slug) => $names[$slug] ?? $slug)->implode(', ') ?: __('Yok') }}</td>
                        <td data-label="{{ __('Geçerlilik') }}">{{ App\Support\SiteTime::local($record->expires_at)?->translatedFormat('j F Y') }}</td>
                        <td data-label="{{ __('Politika') }}">{{ $record->policy }}</td>
                        <td data-label="{{ __('Numara') }}">{{ $record->uuid }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $records->links('panel.pagination') }}
    @endif
    @can('panel', [App\Enums\PanelArea::Privacy, App\Enums\PanelAction::Publish])
        @if ($expired > 0)
            <form method="post" action="{{ route('twill.tercih-kayitlari.purge') }}" class="pnl-actions">@csrf @method('delete')<button class="pnl-button">{{ __('Saklama süresi dolan :count kaydı sil', ['count' => $expired]) }}</button></form>
        @endif
    @endcan
@endsection
