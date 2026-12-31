{{-- Bakım modunun erişim mesajı: panelden yazılır, sitenin renklerini kullanır. --}}
@php $site = App\Design\Data\Chrome::current([]); @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ __('site.direction') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?: $site->name }}</title>
    @include('partials.theme')
</head>
<body class="flex min-h-dvh flex-col">
    <main class="wrap my-auto py-16">
        <p class="text-lg font-semibold">{{ $site->name }}</p>
        <h1 class="mt-6 max-w-[16ch] text-title font-bold">{{ $title }}</h1>
        <p class="mt-6 max-w-prose whitespace-pre-line text-lead text-muted">{{ $text }}</p>
        @if ($site->email)
            <p class="mt-8"><a class="font-medium underline" href="mailto:{{ $site->email }}">{{ $site->email }}</a></p>
        @endif
    </main>
</body>
</html>
