<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')
    @if ($favicon = $settings->image('favicon', 'default', ['w' => 192, 'h' => 192, 'fm' => 'png', 'fit' => 'crop'], true))
        <link rel="icon" type="image/png" href="{{ $favicon }}">
    @endif
    @vite(app(App\Site\Site::class)->themeEntry())
</head>
<body class="flex min-h-dvh flex-col">
    <a href="#icerik" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-paper focus:px-4 focus:py-3">{{ __('site.skip_to_content') }}</a>
    @if ($preview)
        <p class="bg-ink px-4 py-2 text-center text-sm text-paper" role="status">{{ __('site.preview') }}</p>
    @endif
    @include('partials.header')
    <main id="icerik" class="flex-1">
        @yield('content')
    </main>
    @include('partials.footer')
</body>
</html>
