{{-- Bülten kaydı. Servis panelden bağlıysa form siteye, dış adres yazılmışsa o adrese gider. --}}
@props(['id', 'newsletter', 'field' => '', 'button' => '', 'tone' => 'accent'])
@php
    $own = $newsletter['own'] ?? false;
    $status = $own ? (session('newsletter_status', [])[$id] ?? null) : null;
    $note = $own ? app(App\Settings\Settings::class)->textOrDefault('entegrasyonlar.newsletter_note') : '';
    $describedBy = implode(' ', array_filter([$status === 'invalid' ? "$id-hata" : null, $note !== '' ? "$id-not" : null]));
@endphp
<div id="{{ $id }}" {{ $attributes }}>
    @if ($status === 'sent')
        <p role="status" class="border-s-4 border-current ps-4 font-medium">{{ __('site.newsletter.success') }}</p>
    @else
        <form action="{{ $newsletter['action'] }}" method="post" @if ($own) novalidate @endif>
            @if ($own)
                @csrf
                <input type="hidden" name="locale" value="{{ app()->getLocale() }}">
                <input type="hidden" name="yer" value="{{ $id }}">
                <div class="sr-only" aria-hidden="true"><label>{{ __('site.newsletter.trap') }}<input name="web_sitesi" tabindex="-1" autocomplete="off"></label></div>
            @endif
            @if ($status === 'failed')
                <p role="alert" class="mb-4 border-s-4 border-current ps-4 font-medium">{{ __('site.newsletter.error') }}</p>
            @endif
            <x-ui.field :id="$id.'-eposta'" :label="__('site.newsletter.email')" type="email" :name="$newsletter['field']" autocomplete="email" required :value="$status === null ? null : old('email')"
                :class="$field" :aria-invalid="$status === 'invalid' ? 'true' : null" :aria-describedby="$describedBy ?: null" />
            @if ($status === 'invalid')
                <p id="{{ $id }}-hata" role="alert" class="mt-2 font-medium">{{ __('site.newsletter.invalid') }}</p>
            @endif
            <x-ui.button :$tone :class="$button" :disabled="$own && App\Newsletter\Newsletter::isPreview()">{{ __('site.newsletter.submit') }}</x-ui.button>
            @if ($note !== '')
                <p id="{{ $id }}-not" class="mt-4 text-sm">{{ $note }}</p>
            @endif
        </form>
    @endif
</div>
