@if ($articles)
    <section class="section-band bg-tint">
        <div class="wrap">
            <div class="mb-10 flex flex-wrap items-baseline justify-between gap-4">
                @if ($title !== '')
                    <x-ui.heading>{{ $title }}</x-ui.heading>
                @endif
                <a class="py-2 font-semibold underline" href="{{ $newsUrl }}">{{ __('site.news.all') }}</a>
            </div>
            @include($design, ['articles' => $articles, 'heading' => $title !== '' ? 'h3' : 'h2'])
        </div>
    </section>
@endif
