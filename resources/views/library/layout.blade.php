<!doctype html>
<html lang="{{ config('twill.locale') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ __('Tasarım kütüphanesi') }}</title>
    @vite(['resources/css/fonts/hanken-grotesk.css', 'resources/library/library.css', 'resources/library/library.js'])
</head>
<body class="@yield('class')" data-metinler='@json(['kopya' => __('Kopyalanamadı. Metni seçip elle kopyalayın.'), 'yok' => __('Eşleşen seçenek yok. Daha kısa bir sözcük deneyin veya aileyi değiştirin.'), 'sayi' => __(':count seçenek')], JSON_HEX_APOS | JSON_UNESCAPED_UNICODE)'>
    <a class="atla" href="#icerik">{{ __('İçeriğe geç') }}</a>
    <header class="ust">
        <a class="ad" href="{{ route('twill.kutuphane.index', absolute: false) }}">{{ __('Tasarım kütüphanesi') }}</a>
        <nav aria-label="{{ __('Kütüphane') }}">
            <a href="{{ route('twill.kutuphane.index', absolute: false) }}" @if (! request()->routeIs('twill.kutuphane.builder')) aria-current="page" @endif>{{ __('Seçenekler') }}</a>
            <a href="{{ route('twill.kutuphane.builder', absolute: false) }}" @if (request()->routeIs('twill.kutuphane.builder')) aria-current="page" @endif>{{ __('Sayfa oluştur') }}</a>
            <a href="{{ route('twill.ayar.edit', 'gorunum', false) }}">{{ __('Tema ayarları') }}</a>
            <a href="{{ route('twill.dashboard', absolute: false) }}">{{ __('Panele dön') }}</a>
        </nav>
    </header>
    @yield('content')
    <p id="duyuru" class="duyuru" role="status" @if (! session('durum')) hidden @endif>{{ session('durum') }}</p>
</body>
</html>
