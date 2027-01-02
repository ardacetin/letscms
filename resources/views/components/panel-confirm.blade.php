@props(['label', 'text', 'name' => null])
{{-- Geri alınamayan işlem: ilk basış uyarıyı açar, ikincisi yapar. --}}
<details class="pnl-confirm">
    <summary class="pnl-button pnl-button--quiet" @if ($name) aria-label="{{ $name }}" @endif>{{ $label }}</summary>
    <div class="pnl-confirm__box">
        <p>{{ $text }}</p>
        {{ $slot }}
    </div>
</details>
