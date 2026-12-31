@props(['site', 'class' => 'h-9 w-auto lg:h-11', 'textClass' => 'font-display text-2xl font-extrabold'])
@if ($site->logo)
    <img src="{{ $site->logo['src'] }}" alt="{{ $site->name }}" width="{{ $site->logo['width'] }}" height="{{ $site->logo['height'] }}" class="{{ $class }}">
@else
    <span class="{{ $textClass }}">{{ $site->name }}</span>
@endif
