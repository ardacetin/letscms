@extends('layouts.site')

@section('content')
    @include('partials.page-header')
    {!! $item->renderBlocks() !!}

    <div class="wrap section-gap grid gap-14 lg:grid-cols-[3fr_2fr] lg:gap-20">
        <div>@includeWhen($form, 'partials.form')</div>

        @if ($site->hasContact())
            <div class="self-start bg-tint p-8 lg:p-10">
                <h2 class="text-2xl font-bold">{{ __('site.footer.contact') }}</h2>
                <dl class="mt-6 space-y-5">
                    @if ($site->email)
                        <div><dt class="text-sm text-muted">{{ __('site.contact.email') }}</dt><dd><a class="font-medium underline" href="mailto:{{ $site->email }}">{{ $site->email }}</a></dd></div>
                    @endif
                    @if ($site->phone)
                        <div><dt class="text-sm text-muted">{{ __('site.contact.phone') }}</dt><dd><a class="font-medium underline" href="{{ $site->phoneHref() }}"><bdi dir="ltr">{{ $site->phone }}</bdi></a></dd></div>
                    @endif
                    @if ($site->address)
                        <div><dt class="text-sm text-muted">{{ __('site.contact.address') }}</dt><dd class="whitespace-pre-line">{{ $site->address }}</dd></div>
                    @endif
                </dl>
            </div>
        @endif
    </div>
    @if (($map = app(App\Settings\ConsentServices::class)->find('maps')) && $map['id'] !== '')
        <div class="wrap section-gap">
            @include('tools.embed', ['service' => 'maps', 'url' => $map['id'], 'link' => $site->mapUrl ?? 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($site->address ?: $site->name), 'title' => $site->address ?: $site->name] + app(App\Tools\Consent::class)->embed('maps'))
        </div>
    @endif
@endsection
