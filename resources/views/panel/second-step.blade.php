@extends('twill::auth.layout', ['route' => route('twill.giris-dogrula.check'), 'screenTitle' => __('Giriş kodu')])

@section('form')
    @if ($errors->any())<p class="login__fieldset" role="alert" style="color: #ff9d94">{{ $errors->first() }}</p>@endif
    <fieldset class="login__fieldset">
        <label class="login__label" style="color: #c4c4c4" for="kod">{{ __('Telefonunuzdaki uygulamanın gösterdiği altı haneli kod') }}</label>
        <input type="text" name="kod" id="kod" class="login__input" required autofocus autocomplete="one-time-code" autocapitalize="none" spellcheck="false" maxlength="40" aria-describedby="kod-yardim">
        <p id="kod-yardim" class="f--small" style="margin-top: 10px; color: #c4c4c4">{{ __('Telefonunuz yanınızda değilse yedek kodlarınızdan birini yazın. O da yoksa sitenin yöneticisinden girişinizi sıfırlamasını isteyin.') }}</p>
    </fieldset>
    <input class="login__button" type="submit" value="{{ __('Giriş yap') }}">
    <p class="f--small" style="margin-top: 20px"><button type="submit" formaction="{{ route('twill.logout') }}" formnovalidate style="padding: 6px 0; background: none; border: 0; color: #fff; cursor: pointer; text-decoration: underline">{{ __('Vazgeç ve çıkış yap') }}</button></p>
@stop
