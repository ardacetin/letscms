@php
    $items = $menus->items('footer');
    $social = $settings->socialLinks();
@endphp
<footer class="bg-brand text-on-brand">
    <div class="wrap grid gap-10 py-14 md:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
        <div>
            <p class="font-display text-3xl font-extrabold">{{ $settings->name }}</p>
            @if ($settings->address || $settings->phone || $settings->email)
                <address class="mt-5 space-y-1 not-italic">
                    @if ($settings->address)
                        <p class="max-w-sm whitespace-pre-line">{{ $settings->address }}</p>
                    @endif
                    @if ($settings->phone)
                        <p><a class="inline-block py-1 underline-offset-4 hover:underline" href="{{ $settings->phoneHref() }}">{{ $settings->phone }}</a></p>
                    @endif
                    @if ($settings->email)
                        <p><a class="inline-block py-1 underline-offset-4 hover:underline" href="mailto:{{ $settings->email }}">{{ $settings->email }}</a></p>
                    @endif
                </address>
            @endif
        </div>
        @if ($items)
            <nav aria-label="{{ __('site.footer_navigation') }}">
                <ul class="space-y-1">
                    @foreach ($items as $item)
                        <li><a href="{{ $item['url'] }}" class="inline-block py-1 underline-offset-4 hover:underline">{{ $item['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
        @if ($social)
            <nav aria-label="{{ __('site.footer.social') }}">
                <ul class="space-y-1">
                    @foreach ($social as $label => $url)
                        <li><a href="{{ $url }}" rel="noopener" class="inline-block py-1 underline-offset-4 hover:underline">{{ $label }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </div>
</footer>
