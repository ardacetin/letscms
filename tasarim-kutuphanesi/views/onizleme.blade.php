<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} önizlemesi</title>
    @vite([...$design->fontEntries(), $styles, 'resources/js/site.js', 'tasarim-kutuphanesi/js/onizleme.js'])
    @if ($css = $design->css())
        <style>{!! $css !!}</style>
    @endif
</head>
<body @class(['flex min-h-dvh flex-col', 'with-rail' => in_array('header', $parts, true) && $design->hasAside()]) @if ($parts === ['textimage', 'footer']) data-sona @endif>
    <x-shell :$site :$overlay
             :header="in_array('header', $parts, true) ? $design->view(App\Design\Family::Header) : null"
             :footer="in_array('footer', $parts, true) ? $design->view(App\Design\Family::Footer) : null">
        {{-- Aşağıdaki görünümler sitedeki blokların kullandığı dosyaların aynısıdır. --}}
        @foreach (array_diff($parts, ['header', 'footer']) as $part)
            @if ($part === 'hero')
                @include('blocks.hero', ['design' => $heroView])
            @elseif ($part === 'news')
                @include('blocks.latest-news', ['title' => 'Son haberler', 'newsUrl' => $site->newsUrl, 'design' => $cardView])
            @else
                @include($blocks[$part]['view'], $blocks[$part])
            @endif
        @endforeach
    </x-shell>
</body>
</html>
