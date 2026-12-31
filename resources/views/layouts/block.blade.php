{{-- Panelin blok düzenleyicisindeki tekil blok önizlemesi. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @vite(app(App\Site\Site::class)->themeEntry())
</head>
<body>
    @yield('content')
</body>
</html>
