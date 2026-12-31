@extends('panel.layout', ['title' => 'API anahtarları', 'lead' => 'Başka bir yazılım siteye bu anahtarla bağlanır. Anahtar, onu açan kişinin adına çalışır ve yetkisini aşamaz; o kullanıcı kapatılırsa anahtar da durur.'])

@section('panel')
    @if ($plain)
        <div class="pnl-note pnl-note--ok" role="status">
            <p><label for="yeni-anahtar"><strong>Yeni anahtar.</strong> Şimdi kopyalayın; bir daha gösterilmez.</label></p>
            <p class="pnl-form"><input id="yeni-anahtar" readonly value="{{ $plain }}" autocomplete="off" spellcheck="false" onfocus="this.select()"></p>
        </div>
    @endif
    @unless ($open)
        <p class="pnl-note pnl-note--warn">API ve MCP kapalı; anahtarlar çalışmaz. <a href="{{ route('twill.ayar.edit', 'api') }}">API ve MCP erişimi</a> bölümünden açıp yayımlayın.</p>
    @endunless

    @if ($keys->isEmpty())
        <p class="pnl-note">Henüz anahtar yok.</p>
    @else
        <table class="pnl-table">
            <thead><tr><th scope="col">Ad</th><th scope="col">İzinler</th><th scope="col">Açan</th><th scope="col">Son kullanım</th><th scope="col">Durum</th><th scope="col"><span class="pnl-hidden">İşlem</span></th></tr></thead>
            <tbody>
                @foreach ($keys as $key)
                    @php $state = $key->revoked_at ? 'İptal edildi' : ($key->expires_at?->isPast() ? 'Süresi doldu' : ($key->expires_at ? App\Support\SiteTime::local($key->expires_at)->translatedFormat('j F Y').' tarihine kadar' : 'Süresiz')); @endphp
                    <tr>
                        <th scope="row">{{ $key->name }}<br><span class="pnl-muted">{{ $key->hint }}…</span></th>
                        <td data-label="İzinler">{{ implode(', ', $key->scopes) }}</td>
                        <td data-label="Açan">{{ $key->owner?->name ?? 'Silinmiş kullanıcı' }}</td>
                        <td data-label="Son kullanım">{{ App\Support\SiteTime::local($key->last_used_at)?->translatedFormat('j F Y H:i') ?? 'Hiç' }}</td>
                        <td data-label="Durum">{{ $state }}</td>
                        <td>@if (! $key->revoked_at)<form method="post" action="{{ route('twill.api-anahtarlari.revoke', $key->id) }}">@csrf @method('delete')<button class="pnl-button pnl-button--quiet" aria-label="{{ $key->name }} anahtarını iptal et">İptal et</button></form>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <section class="pnl-section">
        <h2>Yeni anahtar</h2>
        <form method="post" action="{{ route('twill.api-anahtarlari.store') }}" class="pnl-form">
            @csrf
            <label for="ad">Anahtarın adı</label>
            <input id="ad" name="ad" value="{{ $plain ? '' : old('ad') }}" maxlength="80" required aria-describedby="ad-ipucu">
            <span id="ad-ipucu" class="pnl-muted">Bağlanacak yazılımın adını yazın. Her yazılıma ayrı anahtar açın.</span>
            <fieldset>
                <legend><strong>İzinler</strong></legend>
                @foreach ($scopes as $scope)
                    <label class="pnl-check"><input type="checkbox" name="izinler[]" value="{{ $scope->value }}" @checked(! $plain && in_array($scope->value, (array) old('izinler'), true))><span>{{ $scope->label() }} <span class="pnl-muted">({{ $scope->value }})</span></span></label>
                @endforeach
            </fieldset>
            <label for="sure">Geçerlilik</label>
            <select id="sure" name="sure">
                @foreach ($days as $value => $label)<option value="{{ $value }}" @selected((string) $value === '90')>{{ $label }}</option>@endforeach
            </select>
            <button class="pnl-button pnl-button--main">Anahtar aç</button>
        </form>
    </section>
@endsection
