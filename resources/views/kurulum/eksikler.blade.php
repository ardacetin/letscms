@extends('kurulum.duzen')
@section('title', 'Kurulumdan önce')
@section('lead', 'Aşağıdakileri düzeltip bu sayfayı yenileyin. Hepsi tamam olunca kurulum formu açılır.')
@section('content')
    <div class="sheet">
        <ul class="tasks">
            @foreach ($problems as $problem)<li>{{ $problem }}</li>@endforeach
        </ul>
        <a class="button" href="">Yeniden denetle</a>
    </div>
@endsection
