@extends('layouts.site')

@section('content')
    <div class="wrap section-gap">
        <h1 class="text-title font-bold">{{ __('site.search.title') }}</h1>
        <x-ui.search :$service id="sonuc-arama" large :value="$terms->query" class="mt-8 max-w-4xl" />
        @if ($terms->query !== '')
            @if ($results->isEmpty())
                <div role="status" class="mt-10 max-w-prose">
                    <p class="text-lead">{{ __('site.search.none', ['query' => $terms->query]) }}</p>
                    <p class="mt-3 text-muted">{{ __('site.search.hint') }}</p>
                </div>
            @else
                <p role="status" class="mt-10 text-muted">{{ __('site.search.found', ['count' => $results->total()]) }}</p>
                <ul class="mt-4 max-w-4xl">
                    @foreach ($results as $result)
                        <li class="group relative border-t border-line py-7">
                            <h2 class="type-small text-2xl"><a href="{{ $result->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $result->title }}</a></h2>
                            @if ((string) $result->excerpt !== '')
                                <p class="mt-2 max-w-prose">{{ $result->excerpt }}</p>
                            @endif
                            <p class="mt-2 text-note text-muted">{{ $result->type }}@if ($result->date), <x-ui.date :date="$result->date" />@endif</p>
                        </li>
                    @endforeach
                </ul>
                <x-ui.pagination :paginator="$results" :previous="__('site.search.previous')" :next="__('site.search.next')" />
            @endif
        @endif
    </div>
@endsection
