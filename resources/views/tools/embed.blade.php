{{-- İzin gelene kadar dış servise hiçbir istek gitmez; yalnızca kendi görseliniz ve açıklama vardır. --}}
<div class="embed" data-embed="{{ $service }}" data-src="{{ $url }}" data-title="{{ $title }}">
    @if ($picture ?? null)<x-picture :image="$picture" sizes="(min-width: 64rem) 46vw, 92vw" />@endif
    <div class="embed-note">
        <p><strong>{{ __("site.consent.blocked.$service.title") }}</strong></p>
        <p>{{ __("site.consent.blocked.$service.text") }} {{ __('site.consent.blocked.category', ['category' => $names]) }}</p>
        <p class="embed-actions">
            <button type="button" data-allow="{{ implode(' ', $categories) }}" hidden>{{ __("site.consent.blocked.$service.button") }}</button>
            <a href="{{ $link }}" target="_blank" rel="noopener noreferrer">{{ __('site.consent.blocked.link') }}</a>
        </p>
    </div>
</div>
