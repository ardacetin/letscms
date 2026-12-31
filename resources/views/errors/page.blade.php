@extends('layouts.site', ['seo' => new App\Support\Seo(title: __('site.errors.'.$code.'.title'), indexable: false)])

@section('content')
    <div class="wrap section-gap">
        <h1 class="max-w-[14ch] text-title font-bold">{{ __('site.errors.'.$code.'.title') }}</h1>
        <p class="mt-6 max-w-prose text-lead text-muted">{{ __('site.errors.'.$code.'.text') }}</p>
        @if ($code === '404' && isset($site->search['own']))
            <x-ui.search :service="$site->search" id="sayfa-arama" class="mt-9 max-w-xl" />
        @endif
        <p class="mt-9"><a class="button" href="{{ $urls->homeLink($locale) }}">{{ __('site.errors.home') }}</a></p>
    </div>
@endsection
