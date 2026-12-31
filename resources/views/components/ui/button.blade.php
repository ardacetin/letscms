{{-- Bağlantı verilirse <a>, verilmezse <button>. tone: accent | brand | ink | paper --}}
@props(['href' => null, 'tone' => 'accent', 'type' => 'submit'])
@php
    $classes = ['button', 'button-brand' => $tone === 'brand', 'bg-ink! text-paper!' => $tone === 'ink', 'bg-paper! text-ink!' => $tone === 'paper'];
@endphp
@if ($href !== null)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class([...$classes, 'cursor-pointer']) }}>{{ $slot }}</button>
@endif
