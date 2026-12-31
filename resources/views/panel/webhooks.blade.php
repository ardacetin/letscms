@extends('panel.layout', ['title' => __('Bildirim kayıtları'), 'lead' => __('Başka yazılımlara giden bildirimler. Teslim edilemeyen bildirim 1, 5, 30 dakika, 2 ve 12 saat sonra yeniden denenir. Kayıtlar 30 gün saklanır.')])

@section('panel')
    <div class="pnl-actions">
        <a class="pnl-button" href="{{ route('twill.ayar.edit', 'webhook') }}">{{ __('Adresleri düzenle') }}</a>
        @foreach ($slots as $slot => $name)
            <form method="post" action="{{ route('twill.bildirimler.test', $slot) }}">@csrf<button class="pnl-button">{{ __(':name: deneme gönder', ['name' => $name]) }}</button></form>
        @endforeach
    </div>

    @if ($deliveries->isEmpty())
        <p class="pnl-note">{{ $slots === [] ? __('Yayında açık bildirim adresi yok.') : __('Henüz bildirim yok.') }}</p>
    @else
        <table class="pnl-table">
            <thead><tr><th scope="col">{{ __('Zaman') }}</th><th scope="col">{{ __('Olay') }}</th><th scope="col">{{ __('Alıcı') }}</th><th scope="col">{{ __('Durum') }}</th><th scope="col"><span class="pnl-hidden">{{ __('İşlem') }}</span></th></tr></thead>
            <tbody>
                @foreach ($deliveries as $delivery)
                    @php $time = App\Support\SiteTime::local($delivery->created_at)->translatedFormat('j F Y H:i'); @endphp
                    <tr>
                        <th scope="row">{{ $time }}</th>
                        <td data-label="{{ __('Olay') }}">{{ $events[$delivery->event] ?? $delivery->event }}@if ($title = $delivery->payload['data']['form'] ?? collect($delivery->payload['data']['title'] ?? [])->first())<br><span class="pnl-muted">{{ $title }}</span>@endif</td>
                        <td data-label="{{ __('Alıcı') }}">{{ $delivery->host }}</td>
                        <td data-label="{{ __('Durum') }}">{{ __(App\Models\WebhookDelivery::STATUSES[$delivery->status]) }}@if ($delivery->response_status) ({{ $delivery->response_status }})@endif @if ($delivery->error)<br><span class="pnl-muted">{{ __($delivery->error) }} {{ __(':count deneme.', ['count' => $delivery->attempts]) }}</span>@endif</td>
                        <td>@if ($delivery->status !== 'gitti')<form method="post" action="{{ route('twill.bildirimler.retry', $delivery->id) }}">@csrf<button class="pnl-button" aria-label="{{ __(':time bildirimini yeniden gönder', ['time' => $time]) }}">{{ __('Yeniden gönder') }}</button></form>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        {{ $deliveries->links('panel.pagination') }}
    @endif
@endsection
