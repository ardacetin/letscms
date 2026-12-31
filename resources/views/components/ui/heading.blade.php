@props(['as' => 'h2', 'size' => 'type-heading'])
<{{ $as }} {{ $attributes->class($size) }}>{{ $slot }}</{{ $as }}>
