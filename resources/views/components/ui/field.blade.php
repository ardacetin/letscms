{{-- Etiketli tek satır alan. labelClass="sr-only" etiketi yalnızca ekran okuyucuya bırakır. --}}
@props(['id', 'label', 'labelClass' => 'mb-2 block font-semibold'])
<div>
    <label for="{{ $id }}" class="{{ $labelClass }}">{{ $label }}</label>
    <input id="{{ $id }}" {{ $attributes->class('field') }}>
</div>
