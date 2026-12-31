{{-- Bildirim ve tercih penceresi. Üç düğme her zaman aynı sınıfı kullanır; reddetmeyi zayıflatan bir ayar yoktur. --}}
@php $consent = $tools->consent; $t = $consent['texts']; @endphp
@if ($consent['banner'])
    @php $modal = $consent['layout'] === 'pencere'; @endphp
    <{{ $modal ? 'dialog' : 'section' }} class="consent" data-consent data-layout="{{ $consent['layout'] }}" data-corner="{{ $consent['corner'] }}" data-tone="{{ $consent['tone'] }}" aria-labelledby="cerez-baslik" @unless ($modal) hidden @endunless>
        <button type="button" class="tool-dialog-close" data-dismiss aria-label="{{ __('site.close') }}">@include('tools.icon', ['name' => 'kapat'])</button>
        <div class="consent-text">
            @if ($consent['logo'] && $site->logo)<img src="{{ $site->logo['src'] }}" alt="{{ $site->name }}">@endif
            <h2 id="cerez-baslik" @if ($modal) tabindex="-1" autofocus @endif>{{ $t['title'] }}</h2>
            <p>{{ $t['text'] }}</p>
            @if ($consent['policy'] || $consent['privacy'])
                <p class="consent-links">@foreach (array_filter([$consent['policy'], $consent['privacy']]) as $page)<a href="{{ $page['url'] }}">{{ $page['title'] }}</a> @endforeach</p>
            @endif
        </div>
        <div class="consent-actions">
            <button type="button" data-choose="all">{{ $t['accept'] }}</button>
            <button type="button" data-choose="none">{{ $t['reject'] }}</button>
            <button type="button" data-open-dialog="cerez-tercihleri" aria-haspopup="dialog">{{ $t['manage'] }}</button>
        </div>
        <p class="tool-status" role="alert" data-status></p>
    </{{ $modal ? 'dialog' : 'section' }}>
@endif
<dialog id="cerez-tercihleri" class="tool-dialog consent-dialog" data-preferences aria-labelledby="tercih-baslik">
    <div class="tool-dialog-head">
        <h2 id="tercih-baslik" tabindex="-1" autofocus>{{ $t['preferences_title'] }}</h2>
        <button type="button" class="tool-dialog-close" data-close aria-label="{{ __('site.close') }}">@include('tools.icon', ['name' => 'kapat'])</button>
    </div>
    <p>{{ $consent['asks'] ? $t['preferences_text'] : __('site.consent.none_active') }}</p>
    <form data-preferences-form>
        @foreach ($consent['categories'] as $category)
            <section class="consent-category" aria-labelledby="kategori-{{ $category['slug'] }}">
                <div class="consent-category-head">
                    <h3 id="kategori-{{ $category['slug'] }}">{{ $category['name'] }}</h3>
                    @if ($category['required'])
                        <span>{{ __('site.consent.required') }}</span>
                    @else
                        <input type="checkbox" role="switch" name="kategori" value="{{ $category['slug'] }}" aria-labelledby="kategori-{{ $category['slug'] }}">
                    @endif
                </div>
                <p>{{ $category['text'] }}</p>
                @if ($category['inventory'] !== [] || $category['basis'] !== '')
                    <details>
                        <summary>{{ __('site.consent.inventory') }}</summary>
                        @if ($category['basis'] !== '')<p>{{ __('site.consent.basis') }}: {{ $category['basis'] }}</p>@endif
                        @include('tools.cookie-list', ['rows' => $category['inventory']])
                    </details>
                @endif
            </section>
        @endforeach
        @if ($consent['asks'])
            <p class="consent-small">{{ __('site.consent.third_party') }}</p>
            <div class="consent-actions">
                <button type="submit">{{ $t['save'] }}</button>
                <button type="button" data-choose="all">{{ $t['accept'] }}</button>
                <button type="button" data-choose="none">{{ $t['reject'] }}</button>
            </div>
            <p class="tool-status" role="alert" data-status></p>
        @endif
    </form>
</dialog>
<p class="tool-toast" role="status" data-consent-toast></p>
<script type="application/json" id="cerez-ayari">{!! json_encode($consent['config'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
