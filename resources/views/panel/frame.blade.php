{{-- Gerçek sayfayı üç genişlikte gösteren çerçeve. Genişlik, çerçevenin gerçek görünüm genişliğidir. --}}
<!doctype html>
<html lang="{{ config('twill.locale') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }}</title>
    @vite(['resources/panel/frame.css', 'resources/panel/frame.js'])
</head>
<body>
    <header class="frame-bar">
        <strong>{{ $title }}</strong>
        <span>{{ $drafts ? __('Kayıtlı taslaklar gösteriliyor. Site değişmedi.') : __('Taslak yok; yayındaki ayarlar gösteriliyor.') }}</span>
        <div role="group" aria-label="{{ __('Önizleme genişliği') }}" class="frame-widths">
            @foreach ([390, 768, 1440] as $width)
                <button type="button" data-width="{{ $width }}" aria-pressed="{{ $width === 1440 ? 'true' : 'false' }}">{{ $width }}</button>
            @endforeach
        </div>
    </header>
    <main class="frame-stage" data-stage>
        <iframe src="{{ $source }}" title="{{ __('Sayfa önizlemesi') }}" data-frame></iframe>
    </main>
</body>
</html>
