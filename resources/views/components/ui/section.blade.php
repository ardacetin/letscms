{{-- Bir bloğun bölümü: içerik genişliği, boşluk ve panelden seçilen zemin. --}}
@props(['section' => null, 'as' => 'section', 'wrap' => 'wrap'])
@php
    $ground = $section['ground'] ?? '';
    $near = ['section-attached' => $section['attached'] ?? false];
@endphp
@if ($section['hidden'] ?? false)
@elseif ($ground !== '')
    <{{ $as }} @class(['section-band ground', "ground-$ground", 'ground-dark' => $section['ink'] === '#ffffff', ...$near]) @if ($section['color']) style="--ground: {{ $section['color'] }}; --ground-ink: {{ $section['ink'] }}" @endif>
        <div {{ $attributes->class($wrap) }}>{{ $slot }}</div>
    </{{ $as }}>
@else
    <{{ $as }} {{ $attributes->class([$wrap, 'section-gap', ...$near]) }}>{{ $slot }}</{{ $as }}>
@endif
