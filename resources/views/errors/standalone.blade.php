{{-- Veritabanına, temaya veya derlenmiş dosyalara ihtiyaç duymaz. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ __('site.direction') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('site.errors.'.$code.'.title') }}</title>
    <style>body{font:1.125rem/1.6 system-ui,sans-serif;max-width:34rem;margin:18vh auto;padding:0 1.5rem;color:#1b1f23}h1{font-size:2rem;line-height:1.2}</style>
</head>
<body>
    <h1>{{ __('site.errors.'.$code.'.title') }}</h1>
    <p>{{ __('site.errors.'.$code.'.text') }}</p>
</body>
</html>
