@extends('panel.layout', ['title' => 'Tercih kayıtları', 'lead' => 'Ziyaretçilerin çerez kararları. Kayıtta ad, IP adresi veya tarayıcı bilgisi yoktur. Ziyaretçi adına karar eklenemez ve değiştirilemez.'])

@section('panel')
    <ul class="pnl-status">
        @foreach (App\Http\Controllers\Twill\ConsentRecordController::ACTIONS as $action => $label)
            <li>{{ $label }}, son 30 gün <span>{{ $totals[$action] ?? 0 }}</span></li>
        @endforeach
        <li><a href="{{ route('twill.ayar.edit', 'gizlilik') }}">Saklama süresi</a> <span>{{ $days }} gün</span></li>
    </ul>
    <form method="get" class="pnl-form pnl-section">
        <label for="no">Tercih numarası</label>
        <input id="no" name="no" value="{{ $number }}" maxlength="36">
        <button class="pnl-button">Ara</button>
    </form>
    @if ($records->isEmpty())
        <p class="pnl-note">{{ $number === '' ? 'Henüz kayıt yok.' : 'Bu numarayla kayıt bulunamadı.' }}</p>
    @else
        <table class="pnl-table">
            <thead><tr><th scope="col">Zaman</th><th scope="col">Karar</th><th scope="col">İzin verilen</th><th scope="col">Geçerlilik</th><th scope="col">Politika</th><th scope="col">Numara</th></tr></thead>
            <tbody>
                @foreach ($records as $record)
                    <tr>
                        <td data-label="Zaman">{{ App\Support\SiteTime::local($record->decided_at)?->translatedFormat('j F Y H:i') }}</td>
                        <td data-label="Karar">{{ App\Http\Controllers\Twill\ConsentRecordController::ACTIONS[$record->action] ?? $record->action }}</td>
                        <td data-label="İzin verilen">{{ collect(json_decode($record->categories, true))->map(fn ($slug) => $names[$slug] ?? $slug)->implode(', ') ?: 'Yok' }}</td>
                        <td data-label="Geçerlilik">{{ App\Support\SiteTime::local($record->expires_at)?->translatedFormat('j F Y') }}</td>
                        <td data-label="Politika">{{ $record->policy }}</td>
                        <td data-label="Numara">{{ $record->uuid }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $records->links('panel.pagination') }}
    @endif
    @can('panel', [App\Enums\PanelArea::Privacy, App\Enums\PanelAction::Publish])
        @if ($expired > 0)
            <form method="post" action="{{ route('twill.tercih-kayitlari.purge') }}" class="pnl-actions">@csrf @method('delete')<button class="pnl-button">Saklama süresi dolan {{ $expired }} kaydı sil</button></form>
        @endif
    @endcan
@endsection
