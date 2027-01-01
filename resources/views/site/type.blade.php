@extends('layouts.site')

@section('content')
    <header class="wrap pt-12 lg:pt-20">
        <div class="grid gap-6 lg:grid-cols-[3fr_2fr] lg:items-end lg:gap-16">
            <h1 class="text-title font-bold">{{ $item->listTitle() }}</h1>
            @if ($intro = $item->text('intro'))
                <p class="max-w-prose whitespace-pre-line text-lead text-muted">{{ $intro }}</p>
            @endif
        </div>
    </header>
    <div class="wrap section-gap">
        @if ($archive->filters)
            <nav aria-label="{{ __('site.entry.categories') }}" class="mb-12 border-b border-line">
                <ul class="shelf flex snap-none! gap-x-7">
                    @foreach ($archive->filters as $filter)
                        <li class="shrink-0"><a href="{{ $filter['url'] }}" @if ($filter['active']) aria-current="page" @endif
                               class="block border-b-4 border-transparent py-3 font-semibold no-underline -outline-offset-3! hover:border-line aria-[current=page]:border-brand">{{ $filter['label'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
        @if ($archive->cards === [])
            <p class="text-lead text-muted">{{ __('site.entry.empty') }}</p>
        @else
            @include('partials.entry-cards', ['cards' => $archive->cards, 'layout' => $item->option('layout'), 'heading' => 'h2'])
            <x-ui.pagination :paginator="$archive->entries" :previous="__('site.entry.newer')" :next="__('site.entry.older')" />
        @endif
    </div>
@endsection
