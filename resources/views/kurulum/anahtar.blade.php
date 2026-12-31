@extends('kurulum.duzen')
@section('title', 'Bir satır ekleyin')
@section('lead', 'Kurulum .env dosyasına yazamıyor. Aşağıdaki satırı elle ekleyin, sonra bu sayfayı yenileyin.')
@section('content')
    <div class="sheet">
        <p>Dosyadaki <code>APP_KEY=</code> satırını bununla değiştirin:</p>
        <p><code>APP_KEY={{ $key }}</code></p>
        <a class="button" href="">Yeniden denetle</a>
    </div>
@endsection
