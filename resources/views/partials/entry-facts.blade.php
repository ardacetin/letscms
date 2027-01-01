@foreach ($facts as $fact)
    <div class="min-w-0">
        <dt class="text-sm text-muted">{{ $fact['label'] }}</dt>
        @foreach ($fact['values'] as $value)
            <dd class="font-semibold wrap-anywhere">
                @if ($value['href'])
                    <a class="underline underline-offset-4" href="{{ $value['href'] }}" @if (str_starts_with($value['href'], 'http')) rel="noopener" @endif>{{ $value['text'] }}</a>
                @else
                    {{ $value['text'] }}
                @endif
            </dd>
        @endforeach
    </div>
@endforeach
