{{-- Twill formu olmayan panel ekranları. v-pre: panelde yazılan metin Vue şablonu olarak çalışmaz. --}}
@extends('twill::layouts.free')

@push('extra_css')
    @vite('resources/panel/panel.css')
@endpush

@section('customPageContent')
    <div class="pnl" v-pre>
        <header class="pnl-head">
            <h1>{{ $title }}</h1>
            @isset($lead)<p>{{ $lead }}</p>@endisset
        </header>
        @if (session('durum'))
            <p class="pnl-note pnl-note--ok" role="status">{{ session('durum') }}</p>
        @endif
        @if ($errors->any())
            <div class="pnl-note pnl-note--stop" role="alert">
                @foreach (collect($errors->all())->unique() as $message)<p>{{ $message }}</p>@endforeach
            </div>
        @endif
        @yield('panel')
    </div>
@endsection
