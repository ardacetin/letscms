{{-- Kaydın tek bir uzun alanı. Dar sütunda durur; görsel ve galeriler entry sayfasında tam genişliktedir. --}}
@switch($section['kind'])
    @case('heading')
        <div><x-ui.heading>{{ $section['label'] }}</x-ui.heading>@if ($section['text'] !== '')<p class="mt-3 max-w-prose text-lead text-muted">{{ $section['text'] }}</p>@endif</div>
        @break
    @case('html')
        <section><x-ui.heading class="mb-5">{{ $section['label'] }}</x-ui.heading><div class="prose">{{ $section['html'] }}</div></section>
        @break
    @case('text')
        <section><x-ui.heading class="mb-5">{{ $section['label'] }}</x-ui.heading><div class="prose">@foreach ($section['paragraphs'] as $paragraph)<p>{!! nl2br(e($paragraph)) !!}</p>@endforeach</div></section>
        @break
    @case('document')
        <section class="group relative flex items-start gap-x-5 border-y border-line py-6">
            <x-ui.icon name="document" class="mt-0.5 size-6 text-muted" />
            <div class="min-w-0 flex-1">
                <h2 class="text-lg font-bold leading-snug"><a class="underline decoration-line underline-offset-4 after:absolute after:inset-0 group-hover:decoration-current" href="{{ $section['file']['url'] }}" @if ($section['file']['language']) hreflang="{{ $section['file']['language'] }}" @endif>{{ $section['label'] }}</a></h2>
                <p class="mt-1.5 text-sm text-muted">{{ $section['file']['type'] }}, {{ $section['file']['size'] }}</p>
            </div>
        </section>
        @break
    @case('video')
        @php $watch = 'https://www.youtube.com/watch?v='.$section['video']; @endphp
        <section>
            <x-ui.heading class="mb-5">{{ $section['label'] }}</x-ui.heading>
            @if ($section['consent'])
                @include('tools.embed', ['service' => 'youtube', 'url' => 'https://www.youtube-nocookie.com/embed/'.$section['video'], 'link' => $watch, 'title' => $section['label'], 'picture' => null] + $section['consent'])
            @else
                <p><a class="text-link" href="{{ $watch }}" target="_blank" rel="noopener noreferrer">{{ __('site.consent.blocked.watch') }}</a></p>
            @endif
        </section>
        @break
    @case('group')
        <section>
            <x-ui.heading class="mb-5">{{ $section['label'] }}</x-ui.heading>
            <ul class="border-t border-line">
                @foreach ($section['rows'] as $row)
                    <li class="border-b border-line py-4"><dl class="grid gap-x-8 gap-y-2 sm:grid-flow-col sm:auto-cols-fr">@include('partials.entry-facts', ['facts' => $row])</dl></li>
                @endforeach
            </ul>
        </section>
        @break
    @case('related')
        <section>
            <x-ui.heading class="mb-5">{{ $section['label'] }}</x-ui.heading>
            @include('partials.entry-cards', ['cards' => $section['cards'], 'layout' => 'liste', 'heading' => 'h3'])
        </section>
        @break
@endswitch
