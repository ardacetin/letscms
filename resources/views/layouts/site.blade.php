<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')
    @if ($favicon = $settings->image('favicon', 'default', ['w' => 192, 'h' => 192, 'fm' => 'png', 'fit' => 'crop'], true))
        <link rel="icon" type="image/png" href="{{ $favicon }}">
    @endif
    @include('partials.theme')
</head>
<body @class(['flex min-h-dvh flex-col', 'with-rail' => $design->hasAside()])>
    <x-shell :$site :header="$design->view(App\Design\Family::Header)" :footer="$design->view(App\Design\Family::Footer)"
             :overlay="($item ?? null) instanceof App\Models\Page && $item->opensWithOverlay()">
        @if ($preview)
            <x-slot:banner><p class="bg-ink px-4 py-2 text-center text-sm text-paper" role="status">{{ __('site.preview') }}</p></x-slot:banner>
        @endif
        @yield('content')
    </x-shell>
</body>
</html>
