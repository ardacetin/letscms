@extends('kurulum.duzen')
@section('title', $update ? __('Sürümü tamamlayın') : __('Siteyi kurun'))
@section('lead', $update
    ? __('Yeni sürümün dosyaları yüklendi. Veritabanı güncellenince site açılır; içerik ve ayarlar değişmez.')
    : __('Sunucu ve veritabanı hazır. Formu gönderince tablolar ve yönetici hesabı oluşturulur.'))

@php
    // Alan türü ve tarayıcının otomatik doldurma ipucu.
    $inputs = [
        'site_name' => ['text', 'organization'],
        'name' => ['text', 'name'],
        'email' => ['email', 'username'],
    ];
    $groups = $update ? [] : [
        'Site' => $named ? [] : ['site_name'],
        'Yönetici hesabı' => ['name', 'email', 'password', 'password_confirmation'],
    ];
@endphp

@section('content')
    @if ($message || $failed)
        <div class="stop" role="alert" tabindex="-1" id="uyari">
            @if ($message)<p>{{ $message }}</p>@endif
            @if ($failed)
                <ul>@foreach ($failed as $name => $text)<li><a href="#{{ $name }}">{{ $text }}</a></li>@endforeach</ul>
            @endif
        </div>
    @endif

    <form class="sheet" method="post" action="{{ $action }}">
        @csrf
        <input type="hidden" name="dil" value="{{ app()->getLocale() }}">
        @foreach (array_filter($groups) as $title => $names)
            <div class="group">
                <h2>{{ __($title) }}</h2>
                @foreach ($names as $name)
                    @include('kurulum.alan')
                @endforeach
            </div>
        @endforeach
        <div class="group">
            <h2>{{ __('Sunucu sahibi olduğunuzu doğrulayın') }}</h2>
            <p>{{ __('Sunucudaki .env dosyasına yazdığınız DB_PASSWORD değerini girin. Yalnızca karşılaştırılır, kaydedilmez.') }}</p>
            @include('kurulum.alan', ['name' => 'database_password'])
        </div>
        <button class="button" type="submit">{{ $update ? __('Veritabanını güncelle') : __('Kur') }}</button>
    </form>
    <script>
        document.getElementById('uyari')?.focus();
        document.querySelector('form').addEventListener('submit', (event) => {
            const button = event.target.querySelector('button');
            if (button.hasAttribute('aria-disabled')) return event.preventDefault();
            button.setAttribute('aria-disabled', 'true');
            button.textContent = @json(__('Kuruluyor, sayfayı kapatmayın…'));
        });
    </script>
@endsection
