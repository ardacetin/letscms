@props(['site', 'address' => true])
@if ($site->hasContact())
    <address {{ $attributes->class('space-y-1 not-italic') }}>
        @if ($address && $site->address !== '')
            <p class="max-w-sm whitespace-pre-line">{{ $site->address }}</p>
        @endif
        @if ($site->phone !== '')
            <p><a class="text-link" href="{{ $site->phoneHref() }}"><bdi dir="ltr">{{ $site->phone }}</bdi></a></p>
        @endif
        @if ($site->email !== '')
            <p><a class="text-link break-all" href="mailto:{{ $site->email }}">{{ $site->email }}</a></p>
        @endif
    </address>
@endif
