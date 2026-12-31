@php
    [$type, $complete] = $inputs[$name] ?? ['password', $name === 'database_password' ? 'off' : 'new-password'];
    $hint = __('kurulum.hints')[$name] ?? null;
@endphp
<div class="field">
    <label for="{{ $name }}">{{ __('kurulum.fields.'.$name) }}</label>
    @if ($hint)<p class="hint" id="{{ $name }}-not">{{ $hint }}</p>@endif
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $complete }}" required
        @if ($type !== 'password') value="{{ $old[$name] ?? '' }}" @endif
        @if (isset($failed[$name])) aria-invalid="true" @endif
        aria-describedby="{{ $hint ? $name.'-not' : '' }} {{ isset($failed[$name]) ? $name.'-hata' : '' }}">
    @if (isset($failed[$name]))<p class="wrong" id="{{ $name }}-hata">{{ $failed[$name] }}</p>@endif
</div>
