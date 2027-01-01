@php App\Http\Middleware\SecurityHeaders::restrictScripts(); @endphp
<!doctype html>
<html lang="{{ $locale }}" dir="{{ __('site.direction') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')
    @if ($favicon = $settings->medias('genel')->image('favicon', 'default', ['w' => 192, 'h' => 192, 'fm' => 'png', 'fit' => 'crop'], true))
        <link rel="icon" type="image/{{ str_ends_with($favicon, '.svg') ? 'svg+xml' : 'png' }}" href="{{ $favicon }}">
    @endif
    @include('partials.theme')
    @if ($entries = $tools->entries()) @vite($entries) @endif
    @if (request()->attributes->get('has-form')) @vite('resources/js/tools/form.js') @endif
    @if (request()->attributes->get('has-gallery')) @vite(['resources/css/tools/gallery.css', 'resources/js/tools/gallery.js']) @endif
    @includeWhen($tools->button('erisilebilirlik'), 'tools.accessibility-start')
</head>
<body @class(['flex min-h-dvh flex-col', 'with-rail' => $design->hasAside()])>
    <x-shell :$site :header="$design->view(App\Design\Family::Header)" :footer="$design->view(App\Design\Family::Footer)" :sticky="(bool) $design->option('sticky_header')"
             :overlay="($item ?? null) instanceof App\Models\Page && $item->opensWithOverlay()">
        <x-slot:banner>
            @if ($preview)
                <p class="bg-ink px-4 py-2 text-center text-sm text-paper" role="status">{{ __('site.preview') }}</p>
            @endif
            @includeWhen(($tools->announcement['position'] ?? null) === 'ust', 'tools.announcement')
        </x-slot:banner>
        @includeWhen(($tools->announcement['position'] ?? null) === 'icerik', 'tools.announcement')
        @yield('content')
    </x-shell>
    @includeWhen(request()->attributes->get('has-gallery'), 'tools.gallery')
    @includeWhen($tools->consent, 'tools.consent')
    @includeWhen($tools->buttons, 'tools.dock')
    @includeWhen($tools->button('erisilebilirlik'), 'tools.accessibility')
</body>
</html>
