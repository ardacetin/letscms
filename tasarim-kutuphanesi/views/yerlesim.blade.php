<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Tasarım kütüphanesi</title>
    @vite(['resources/css/fonts/hanken-grotesk.css', 'tasarim-kutuphanesi/css/katalog.css', 'tasarim-kutuphanesi/js/katalog.js'])
</head>
<body class="@yield('class')">
    <a class="atla" href="#icerik">İçeriğe geç</a>
    <header class="ust">
        <a class="ad" href="{{ route('katalog.index', absolute: false) }}">Tasarım kütüphanesi</a>
        <nav aria-label="Katalog">
            <a href="{{ route('katalog.index', absolute: false) }}" @if (! request()->routeIs('katalog.builder')) aria-current="page" @endif>Seçenekler</a>
            <a href="{{ route('katalog.builder', absolute: false) }}" @if (request()->routeIs('katalog.builder')) aria-current="page" @endif>Sayfa oluştur</a>
        </nav>
    </header>
    @yield('content')
    <p id="duyuru" class="duyuru" role="status" hidden></p>
</body>
</html>
