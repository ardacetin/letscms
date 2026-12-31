<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Tasarım kütüphanesi</title>
    @vite(['resources/css/fonts/hanken-grotesk.css', 'resources/library/library.css', 'resources/library/library.js'])
</head>
<body class="@yield('class')">
    <a class="atla" href="#icerik">İçeriğe geç</a>
    <header class="ust">
        <a class="ad" href="{{ route('twill.kutuphane.index', absolute: false) }}">Tasarım kütüphanesi</a>
        <nav aria-label="Kütüphane">
            <a href="{{ route('twill.kutuphane.index', absolute: false) }}" @if (! request()->routeIs('twill.kutuphane.builder')) aria-current="page" @endif>Seçenekler</a>
            <a href="{{ route('twill.kutuphane.builder', absolute: false) }}" @if (request()->routeIs('twill.kutuphane.builder')) aria-current="page" @endif>Sayfa oluştur</a>
            <a href="{{ route('twill.ayar.edit', 'gorunum', false) }}">Tema ayarları</a>
            <a href="{{ route('twill.dashboard', absolute: false) }}">Panele dön</a>
        </nav>
    </header>
    @yield('content')
    <p id="duyuru" class="duyuru" role="status" @if (! session('durum')) hidden @endif>{{ session('durum') }}</p>
</body>
</html>
