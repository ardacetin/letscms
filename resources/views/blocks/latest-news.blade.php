@php
    $articles = $articles();
    $title = $text('title');
    $urls = app(App\Support\SiteUrls::class);
@endphp
@if ($articles->isNotEmpty())
    <section class="section-band bg-tint">
        <div class="wrap">
            <div class="mb-10 flex flex-wrap items-baseline justify-between gap-4">
                @if ($title !== '')
                    <h2 class="text-heading font-bold">{{ $title }}</h2>
                @endif
                <a class="py-2 font-semibold underline" href="{{ $urls->newsIndex(app()->getLocale()) }}">{{ __('site.news.all') }}</a>
            </div>
            <div class="grid gap-x-10 gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    @include('partials.article-card', ['heading' => $title !== '' ? 'h3' : 'h2'])
                @endforeach
            </div>
        </div>
    </section>
@endif
