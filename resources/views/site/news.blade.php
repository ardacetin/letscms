@extends('layouts.site')

@section('content')
    @include('partials.page-header')
    {!! $item->renderBlocks() !!}

    {{-- Kart görünümleri çoğunlukla renkli bantta durur; burada zemin sayfanın kendisidir. --}}
    <div class="wrap section-gap [--card-ground:var(--color-paper)]">
        @if ($site->categories)
            <nav aria-label="{{ __('site.news.categories') }}" class="mb-12 border-b border-line">
                <ul class="shelf flex snap-none! gap-x-7">
                    @foreach ([['label' => __('site.news.all'), 'url' => $site->newsUrl, 'active' => ! collect($site->categories)->contains('active', true)], ...$site->categories] as $category)
                        <li class="shrink-0"><a href="{{ $category['url'] }}" @if ($category['active']) aria-current="page" @endif
                               class="block border-b-4 border-transparent py-3 font-semibold no-underline -outline-offset-3! hover:border-line aria-[current=page]:border-brand">{{ $category['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
        @if ($articles->isEmpty())
            <p class="text-lead text-muted">{{ __('site.news.empty') }}</p>
        @else
            @include($design->view(App\Design\Family::Card, $item->card_design), [
                'articles' => App\Design\Data\NewsItem::list($articles->items()),
                'heading' => 'h2',
            ])
            <x-ui.pagination :paginator="$articles" />
        @endif
    </div>
@endsection
