@extends('layouts.site')

@section('content')
    @include('partials.page-header')
    {!! $item->renderBlocks() !!}

    <div class="wrap section-gap grid gap-14 lg:grid-cols-[3fr_2fr] lg:gap-20">
        @include('partials.contact-form')

        @if ($settings->address || $settings->phone || $settings->email)
            <div class="self-start bg-tint p-8 lg:p-10">
                <h2 class="text-2xl font-bold">{{ __('site.footer.contact') }}</h2>
                <dl class="mt-6 space-y-5">
                    @if ($settings->email)
                        <div><dt class="text-sm text-muted">{{ __('site.contact.email') }}</dt><dd><a class="font-medium underline" href="mailto:{{ $settings->email }}">{{ $settings->email }}</a></dd></div>
                    @endif
                    @if ($settings->phone)
                        <div><dt class="text-sm text-muted">{{ __('site.contact.phone') }}</dt><dd><a class="font-medium underline" href="{{ $settings->phoneHref() }}">{{ $settings->phone }}</a></dd></div>
                    @endif
                    @if ($settings->address)
                        <div><dt class="text-sm text-muted">{{ __('site.contact.address') }}</dt><dd class="whitespace-pre-line">{{ $settings->address }}</dd></div>
                    @endif
                </dl>
            </div>
        @endif
    </div>
@endsection
