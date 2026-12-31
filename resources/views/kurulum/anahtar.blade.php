@extends('kurulum.duzen')
@section('title', __('Bir satır ekleyin'))
@section('lead', __('Kurulum .env dosyasına yazamıyor. Aşağıdaki satırı elle ekleyin, sonra bu sayfayı yenileyin.'))
@section('content')
    <div class="sheet">
        <p>{{ __('Dosyadaki APP_KEY= satırını bununla değiştirin:') }}</p>
        <p><code>APP_KEY={{ $key }}</code></p>
        <a class="button" href="">{{ __('Yeniden denetle') }}</a>
    </div>
@endsection
