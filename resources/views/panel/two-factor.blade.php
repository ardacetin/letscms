@extends('panel.layout', ['title' => __('İki aşamalı giriş'), 'lead' => __('Parolanızı ele geçiren biri telefonunuz olmadan panele giremez. Girişte paroladan sonra, telefonunuzdaki uygulamanın ürettiği altı haneli kod da sorulur.')])

@section('panel')
    @if ($codes)
        <section class="pnl-note pnl-note--ok" role="status" aria-labelledby="yedek">
            <h2 id="yedek">{{ __('Yedek kodlarınız') }}</h2>
            <p>{{ __('Şimdi yazdırın veya parola yöneticinize kaydedin; bir daha gösterilmez. Telefonunuz yanınızda olmadığında her biri bir kez giriş kodu yerine geçer. Önceki yedek kodlar artık geçersizdir.') }}</p>
            <ul class="pnl-codes">@foreach ($codes as $code)<li><code>{{ $code }}</code></li>@endforeach</ul>
        </section>
    @endif

    @if ($enabled)
        <section class="pnl-section" aria-labelledby="durum">
            <h2 id="durum">{{ __('Hesabınız') }}</h2>
            <p>{{ __('İki aşamalı giriş açık.') }} {{ __('Kalan yedek kod: :count', ['count' => $left]) }}</p>
            <form method="post" class="pnl-form">
                @csrf
                <label for="kod">{{ __('Uygulamadaki kod veya bir yedek kod') }}</label>
                <input id="kod" name="kod" required autocomplete="one-time-code" autocapitalize="none" spellcheck="false" maxlength="40">
                <div class="pnl-actions">
                    <button class="pnl-button" formaction="{{ route('twill.iki-asama.renew') }}">{{ __('Yeni yedek kodlar oluştur') }}</button>
                    <button class="pnl-button pnl-button--quiet" formaction="{{ route('twill.iki-asama.disable') }}">{{ __('İki aşamalı girişi kapat') }}</button>
                </div>
            </form>
            <p class="pnl-muted">{{ __('Telefon değiştirirken önce kapatın, sonra yeni telefonla yeniden kurun.') }}</p>
        </section>
    @else
        @if ($required)<p class="pnl-note pnl-note--warn">{{ __('Bu sitede hesabınız için iki aşamalı giriş zorunlu. Panelin diğer ekranları kurulumdan sonra açılır.') }}</p>@endif
        <section class="pnl-section" aria-labelledby="kur">
            <h2 id="kur">{{ __('Kurulum') }}</h2>
            <ol class="pnl-steps">
                <li>{{ __('Telefonunuza bir doğrulama uygulaması kurun: Google Authenticator, Microsoft Authenticator, 1Password veya Apple Parolalar uygulaması.') }}</li>
                <li>
                    {{ __('Uygulamada yeni hesap ekleyip bu kareyi okutun.') }}
                    <div class="pnl-qr" role="img" aria-label="{{ __('Kurulum karesi') }}">{!! $qr !!}</div>
                    {{ __('Okutamıyorsanız bu anahtarı elle yazın:') }} <code>{{ $secret }}</code>
                </li>
                <li>{{ __('Uygulamanın gösterdiği kodu ve panel parolanızı yazın.') }}</li>
            </ol>
            <form method="post" action="{{ route('twill.iki-asama.enable') }}" class="pnl-form">
                @csrf
                <input type="email" name="email" value="{{ $user->email }}" autocomplete="username" hidden>
                <label for="kod">{{ __('Altı haneli kod') }}</label>
                <input id="kod" name="kod" required inputmode="numeric" autocomplete="one-time-code" maxlength="10">
                <label for="parola">{{ __('Panel parolanız') }}</label>
                <input id="parola" name="parola" type="password" required autocomplete="current-password">
                <button class="pnl-button pnl-button--main">{{ __('İki aşamalı girişi aç') }}</button>
            </form>
        </section>
    @endif

    @if ($users)
        <section class="pnl-section" aria-labelledby="kisiler">
            <h2 id="kisiler">{{ __('Kullanıcılar') }}</h2>
            <p><a href="{{ route('twill.ayar.edit', 'giris-guvenligi') }}">{{ __('Kimler için zorunlu olduğunu değiştir') }}</a></p>
            <table class="pnl-table">
                <thead><tr><th scope="col">{{ __('Ad') }}</th><th scope="col">{{ __('Durum') }}</th><th scope="col"><span class="pnl-hidden">{{ __('İşlem') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $person)
                        <tr>
                            <th scope="row">{{ $person->name }}<br><span class="pnl-muted">{{ $person->email }}</span></th>
                            <td data-label="{{ __('Durum') }}">{{ isset($confirmed[$person->id]) ? __(':date tarihinden beri açık', ['date' => App\Support\SiteTime::local($confirmed[$person->id])->translatedFormat('j F Y')]) : __('Kurulmadı') }}</td>
                            <td>@if (isset($confirmed[$person->id]) && $person->isNot($user) && ($user->isSuperAdmin() || ! $person->isSuperAdmin()))<form method="post" action="{{ route('twill.iki-asama.reset', $person->id) }}">@csrf @method('delete')<button class="pnl-button pnl-button--quiet" aria-label="{{ __(':name için iki aşamalı girişi sıfırla', ['name' => $person->name]) }}">{{ __('Sıfırla') }}</button></form>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p class="pnl-muted">{{ __('Sıfırlamadan önce isteğin gerçekten o kişiden geldiğini telefonla veya yüz yüze doğrulayın.') }}</p>
        </section>
    @endif
@endsection
