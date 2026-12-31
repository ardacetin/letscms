@php $seo ??= new App\Support\Seo(title: $settings->name, indexable: false); @endphp
<title>{{ $seo->title }}</title>
@if ($seo->description)
    <meta name="description" content="{{ $seo->description }}">
@endif
@unless ($seo->indexable)
    <meta name="robots" content="noindex">
@endunless
@if ($seo->canonical)
    <link rel="canonical" href="{{ $seo->canonical }}">
    <meta property="og:url" content="{{ $seo->canonical }}">
@endif
@foreach ($seo->alternates as $code => $url)
    <link rel="alternate" hreflang="{{ $code }}" href="{{ $url }}">
    @if ($loop->first)
        <link rel="alternate" hreflang="x-default" href="{{ $url }}">
    @endif
@endforeach
<meta property="og:type" content="{{ $seo->type }}">
<meta property="og:site_name" content="{{ $settings->name }}">
<meta property="og:title" content="{{ $seo->title }}">
<meta property="og:locale" content="{{ ['tr' => 'tr_TR', 'en' => 'en_US'][$locale] ?? $locale }}">
@if ($seo->description)
    <meta property="og:description" content="{{ $seo->description }}">
@endif
@if ($seo->publishedAt)
    <meta property="article:published_time" content="{{ $seo->publishedAt }}">
@endif
@if ($seo->image)
    <meta property="og:image" content="{{ $seo->image }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
@endif
