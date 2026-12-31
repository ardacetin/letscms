@extends('kurulum.duzen')
@section('title', $update ? 'Sürüm yüklendi' : 'Kurulum tamamlandı')
@section('lead', $update ? 'Site yeni sürümle açık. İçerik ve ayarlar değişmedi.' : 'Yönetici hesabınız hazır. Bu ekran bir daha açılmaz.')
@section('content')
    <div class="sheet">
        @unless ($update)
            <p>Panelde önce Genel ayarlar bölümünü doldurun, sonra düzeni “Ana sayfa” olan bir sayfa yayımlayın. O zamana kadar ana sayfa boş görünür.</p>
            <p>Sunucudaki <code>.env</code> dosyasının bir kopyasını parola yöneticinizde saklayın. İçindeki <code>APP_KEY</code> kaybolursa kayıtlı servis parolaları okunamaz.</p>
        @endunless
        <a class="button" href="{{ $panel }}">Panele gir</a>
    </div>
@endsection
