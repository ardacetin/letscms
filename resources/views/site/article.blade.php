@extends('layouts.site')

@section('content')
    @php
        $cover = $item->picture('cover', [640, 1024, 1600]);
        $date = App\Support\SiteTime::local($item->publish_start_date);
        $news = App\Design\Data\NewsItem::fromArticle($item);
    @endphp
    <article>
        <header class="wrap pt-12 lg:pt-20">
            <div class="mx-auto max-w-3xl">
                <p class="text-muted">
                    {{ $news->label() }}@if ($date), <time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time>@endif
                </p>
                <h1 class="mt-3 text-heading font-bold lg:text-5xl lg:leading-[1.08]">{{ $item->title }}</h1>
                @if ($item->summary)
                    <p class="mt-6 text-lead text-muted">{{ $item->summary }}</p>
                @endif
                @if ($news->author)
                    <p class="mt-6 flex items-center gap-4 leading-snug">
                        @if ($news->author['picture'])
                            <x-picture :image="$news->author['picture']" sizes="3.5rem" class="size-14! rounded-full!" />
                        @endif
                        <span><span class="block font-semibold">{{ $news->author['name'] }}</span><span class="text-muted">{{ $news->author['title'] }}</span></span>
                    </p>
                @endif
            </div>
            @if ($cover)
                <figure class="mx-auto mt-10 max-w-5xl">
                    <x-picture :image="$cover" sizes="(min-width: 64rem) 64rem, 92vw" eager class="aspect-video" />
                    @if ($cover['caption'])
                        <figcaption class="mt-3 text-sm text-muted">{{ $cover['caption'] }}</figcaption>
                    @endif
                </figure>
            @endif
        </header>
        <div class="article-body">{!! $item->renderBlocks() !!}</div>
    </article>
    <p class="wrap mb-section"><span class="mx-auto block max-w-3xl border-t border-line pt-6"><a class="inline-block py-2 font-semibold underline" href="{{ $urls->newsIndex($locale) }}">{{ __('site.news.all') }}</a></span></p>
@endsection
