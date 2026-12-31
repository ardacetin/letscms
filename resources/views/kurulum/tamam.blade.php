@extends('kurulum.duzen')
@section('title', $update ? __('Sürüm yüklendi') : __('Kurulum tamamlandı'))
@section('lead', $update ? __('Site yeni sürümle açık. İçerik ve ayarlar değişmedi.') : __('Yönetici hesabınız hazır. Bu ekran bir daha açılmaz.'))
@section('content')
    <div class="sheet">
        @unless ($update)
            <p>{{ __('Panelde önce Genel ayarlar bölümünü doldurun, sonra düzeni “Ana sayfa” olan bir sayfa yayımlayın. O zamana kadar ana sayfa boş görünür.') }}</p>
            <p>{{ __('Sunucudaki .env dosyasının bir kopyasını parola yöneticinizde saklayın. İçindeki APP_KEY kaybolursa kayıtlı servis parolaları okunamaz.') }}</p>
        @endunless
        <a class="button" href="{{ $panel }}">{{ __('Panele gir') }}</a>
    </div>
@endsection
