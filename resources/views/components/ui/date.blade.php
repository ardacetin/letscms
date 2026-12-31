@props(['date', 'format' => 'j F Y'])
@if ($date)<time datetime="{{ $date->toDateString() }}" {{ $attributes }}>{{ $date->translatedFormat($format) }}</time>@endif
