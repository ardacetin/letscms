{{-- Menü satırı. Adresi olmayan başlık bağlantı değildir. --}}
@props(['item'])
@if ($item['url'] !== null)
    <a href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif {{ $attributes->class('no-underline') }}>{{ $item['label'] }}</a>
@else
    <span {{ $attributes }}>{{ $item['label'] }}</span>
@endif
