@extends('panel.layout', ['title' => __('API anahtarları'), 'lead' => __('Başka bir yazılım siteye bu anahtarla bağlanır. Anahtar, onu açan kişinin adına çalışır ve yetkisini aşamaz; o kullanıcı kapatılırsa anahtar da durur.')])

@section('panel')
    @if ($plain)
        <div class="pnl-note pnl-note--ok" role="status">
            <p><label for="yeni-anahtar"><strong>{{ __('Yeni anahtar.') }}</strong> {{ __('Şimdi kopyalayın; bir daha gösterilmez.') }}</label></p>
            <p class="pnl-form"><input id="yeni-anahtar" readonly value="{{ $plain }}" autocomplete="off" spellcheck="false" onfocus="this.select()"></p>
        </div>
        @if ($mcp || $api)
            <section class="pnl-section" aria-labelledby="baglan">
                <h2 id="baglan">{{ __('Bağlantı bilgileri') }}</h2>
                <p class="pnl-muted">{{ __('Anahtar aşağıdaki satırlara yerleştirildi; kopyalayıp kullanın.') }}</p>
                @include('panel.connect')
            </section>
        @endif
    @endif
    @unless ($mcp || $api)
        <p class="pnl-note pnl-note--warn">{{ __('API ve MCP kapalı; anahtarlar çalışmaz. Aşağıdaki bölümden açıp yayımlayın.') }} <a href="{{ route('twill.ayar.edit', 'api') }}">{{ __('API ve MCP erişimi') }}</a></p>
    @endunless

    @if ($keys->isEmpty())
        <p class="pnl-note">{{ __('Henüz anahtar yok.') }}</p>
    @else
        <table class="pnl-table">
            <thead><tr><th scope="col">{{ __('Ad') }}</th><th scope="col">{{ __('İzinler') }}</th><th scope="col">{{ __('Açan') }}</th><th scope="col">{{ __('Son kullanım') }}</th><th scope="col">{{ __('Durum') }}</th><th scope="col"><span class="pnl-hidden">{{ __('İşlem') }}</span></th></tr></thead>
            <tbody>
                @foreach ($keys as $key)
                    @php $state = $key->revoked_at ? __('İptal edildi') : ($key->expires_at?->isPast() ? __('Süresi doldu') : ($key->expires_at ? __(':date tarihine kadar', ['date' => App\Support\SiteTime::local($key->expires_at)->translatedFormat('j F Y')]) : __('Süresiz'))); @endphp
                    <tr>
                        <th scope="row">{{ $key->name }}<br><span class="pnl-muted">{{ $key->hint }}…</span></th>
                        <td data-label="{{ __('İzinler') }}">{{ implode(', ', $key->scopes) }}</td>
                        <td data-label="{{ __('Açan') }}">{{ $key->owner?->name ?? __('Silinmiş kullanıcı') }}</td>
                        <td data-label="{{ __('Son kullanım') }}">{{ App\Support\SiteTime::local($key->last_used_at)?->translatedFormat('j F Y H:i') ?? __('Hiç') }}</td>
                        <td data-label="{{ __('Durum') }}">{{ $state }}</td>
                        <td>@if (! $key->revoked_at)<x-panel-confirm :label="__('İptal et')" :text="__('Bu anahtarı kullanan yazılım hemen durur. Anahtar yeniden açılamaz.')" :name="__(':name anahtarını iptal et', ['name' => $key->name])"><form method="post" action="{{ route('twill.api-anahtarlari.revoke', $key->id) }}">@csrf @method('delete')<button class="pnl-button pnl-button--danger">{{ __('Anahtarı iptal et') }}</button></form></x-panel-confirm>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (! $plain && $keys->isNotEmpty() && ($mcp || $api))
        <section class="pnl-section" aria-labelledby="baglan">
            <h2 id="baglan">{{ __('Bağlantı bilgileri') }}</h2>
            <p class="pnl-muted">{{ __('ANAHTARINIZ yazan yere, açarken kopyaladığınız anahtarı koyun. Anahtarı kaybettiyseniz yenisini açın.') }}</p>
            @include('panel.connect')
        </section>
    @endif

    <section class="pnl-section">
        <h2>{{ __('Yeni anahtar') }}</h2>
        <form method="post" action="{{ route('twill.api-anahtarlari.store') }}" class="pnl-form">
            @csrf
            <label for="ad">{{ __('Anahtarın adı') }}</label>
            <input id="ad" name="ad" value="{{ $plain ? '' : old('ad', $keys->isEmpty() && $mcp ? __('Yapay zekâ aracı') : '') }}" maxlength="80" required aria-describedby="ad-ipucu">
            <span id="ad-ipucu" class="pnl-muted">{{ __('Bağlanacak yazılımın adını yazın. Her yazılıma ayrı anahtar açın.') }}</span>
            <fieldset>
                <legend><strong>{{ __('İzinler') }}</strong></legend>
                @foreach ($scopes as $scope)
                    <label class="pnl-check"><input type="checkbox" name="izinler[]" value="{{ $scope->value }}" @checked(! $plain && in_array($scope->value, (array) old('izinler', $keys->isEmpty() ? $suggested : []), true))><span>{{ $scope->label() }} <span class="pnl-muted">({{ $scope->value }})</span></span></label>
                @endforeach
            </fieldset>
            <label for="sure">{{ __('Geçerlilik') }}</label>
            <select id="sure" name="sure">
                @foreach ($days as $value => $label)<option value="{{ $value }}" @selected((string) $value === '90')>{{ $label }}</option>@endforeach
            </select>
            <button class="pnl-button pnl-button--main">{{ __('Anahtar aç') }}</button>
        </form>
    </section>
@endsection
