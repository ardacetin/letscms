<svg class="sema" viewBox="0 0 64 44" aria-hidden="true" focusable="false">
    @foreach (explode('|', $sketch) as $shape)
        @php [$x, $y, $w, $h] = explode(' ', substr($shape, 1)); $kind = $shape[0]; @endphp
        @if ($kind === 'o')
            <circle cx="{{ $x + $w / 2 }}" cy="{{ $y + $h / 2 }}" r="{{ $w / 2 }}" class="i"/>
        @else
            <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" class="{{ $kind }}"/>
        @endif
    @endforeach
</svg>
