@extends('layouts.site')

@section('content')
    @php
        $type = $item->type;
        $view = App\Entries\EntryView::of($item);
        $facts = $view->facts();
        $bands = $view->bands();
        $cover = $item->picture('cover', [640, 1024, 1600]);
        $date = $type->option('dates') ? App\Support\SiteTime::local($item->publish_start_date) : null;
        $list = $urls->type($type, $locale);
        $categories = $type->option('categories') ? $item->categories() : collect();
        // Kısa bilgiler ilk metnin yanında durur; metin yoksa tek satırlık şerit olur.
        $beside = $facts !== [] && ($bands[0]['wide'] ?? true) === false;
    @endphp
    <article>
        <header class="wrap pt-12 lg:pt-20">
            @if ($categories->isNotEmpty() || $date)
                <p class="mb-3 flex flex-wrap gap-x-4 gap-y-1 text-muted">
                    @foreach ($categories as $category)
                        @if ($list)
                            <a class="underline underline-offset-4 hover:text-ink" href="{{ $list }}?{{ http_build_query(['kategori' => $category->key($locale)]) }}">{{ $category->name() }}</a>
                        @else
                            <span>{{ $category->name() }}</span>
                        @endif
                    @endforeach
                    @if ($date)<time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time>@endif
                </p>
            @endif
            <div class="grid gap-6 lg:grid-cols-[3fr_2fr] lg:items-end lg:gap-16">
                <h1 class="text-title font-bold">{{ $item->title }}</h1>
                @if ($item->summary)
                    <p class="max-w-prose text-lead text-muted">{{ $item->summary }}</p>
                @endif
            </div>
            @if ($cover)
                <figure class="mt-10 lg:mt-14">
                    <x-picture :image="$cover" sizes="(min-width: 80rem) 76rem, 92vw" eager class="aspect-video" />
                    @if ($cover['caption'])
                        <figcaption class="mt-3 text-sm text-muted">{{ $cover['caption'] }}</figcaption>
                    @endif
                </figure>
            @endif
        </header>
        @if ($facts !== [] && ! $beside)
            <section class="wrap mt-10" aria-label="{{ __('site.entry.facts') }}">
                <dl class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,11rem),1fr))] gap-x-8 gap-y-6 border-y border-line py-6">@include('partials.entry-facts')</dl>
            </section>
        @endif
        @foreach ($bands as $band)
            @if ($band['wide'])
                @foreach ($band['items'] as $section)
                    @if ($section['kind'] === 'gallery')
                        @include('blocks.gallery', ['title' => $section['label'], 'layout' => 'oranli', 'captions' => true, 'pictures' => $section['pictures']])
                    @else
                        @php $picture = $section['pictures'][0]; @endphp
                        <figure class="wrap section-gap">
                            <x-picture :image="$picture" sizes="(min-width: 80rem) 76rem, 92vw" class="h-auto! max-h-[85vh] object-contain!" />
                            @if ($picture['caption'])
                                <figcaption class="mt-3 text-sm text-muted">{{ $picture['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endif
                @endforeach
            @else
                <div @class(['wrap section-gap', 'grid gap-10 lg:grid-cols-[minmax(0,1fr)_17rem] lg:gap-20' => $beside && $loop->first])>
                    @if ($beside && $loop->first)
                        <aside class="lg:order-last" aria-label="{{ __('site.entry.facts') }}">
                            <dl class="grid grid-cols-[repeat(auto-fit,minmax(min(100%,11rem),1fr))] gap-x-8 gap-y-5 border-t-4 border-brand pt-5 lg:sticky lg:top-28">@include('partials.entry-facts')</dl>
                        </aside>
                    @endif
                    <div class="max-w-4xl min-w-0 space-y-14">
                        @foreach ($band['items'] as $section)
                            @include('partials.entry-section')
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
        @if ($type->option('builder'))
            {!! $item->renderBlocks() !!}
        @endif
    </article>
    @if ($list)
        <p class="wrap section-gap"><span class="block border-t border-line pt-6"><a class="inline-block py-2 font-semibold underline" href="{{ $list }}">{{ __('site.entry.back', ['name' => $type->listTitle()]) }}</a></span></p>
    @endif
@endsection
