{{-- Yalnızca bu içeriğin yayında olan dilleri listelenir. --}}
@if (count($alternates) > 1)
    <nav aria-label="{{ __('site.language') }}" class="flex gap-4">
        @foreach ($alternates as $code => $path)
            <a href="{{ $path }}" hreflang="{{ $code }}" lang="{{ $code }}" @if ($code === $locale) aria-current="true" @endif
               class="py-2 underline-offset-4 hover:underline aria-current:font-semibold">{{ trans('site.language_name', [], $code) }}</a>
        @endforeach
    </nav>
@endif
