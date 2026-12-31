@extends('layouts.site')

@section('content')
    @include('partials.page-header')
    {!! $item->renderBlocks() !!}

    <div class="wrap section-gap">
        @if ($articles->isEmpty())
            <p class="text-lead text-muted">{{ __('site.news.empty') }}</p>
        @else
            <div class="grid gap-x-10 gap-y-14 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($articles as $article)
                    @include('partials.article-card')
                @endforeach
            </div>
            @if ($articles->hasPages())
                <nav aria-label="{{ __('site.news.pagination') }}" class="mt-16 flex items-center justify-between gap-4 border-t border-line pt-6">
                    <span>@if ($articles->previousPageUrl())<a rel="prev" class="inline-block py-3 font-semibold underline" href="{{ $articles->currentPage() === 2 ? $articles->path() : $articles->previousPageUrl() }}">{{ __('site.news.newer') }}</a>@endif</span>
                    <span class="text-muted">{{ $articles->currentPage() }} / {{ $articles->lastPage() }}</span>
                    <span>@if ($articles->nextPageUrl())<a rel="next" class="inline-block py-3 font-semibold underline" href="{{ $articles->nextPageUrl() }}">{{ __('site.news.older') }}</a>@endif</span>
                </nav>
            @endif
        @endif
    </div>
@endsection
