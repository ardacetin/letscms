@extends('layouts.site')

@section('content')
    @if ($item->hide_title)
        <h1 class="sr-only">{{ $item->title }}</h1>
    @else
        @include('partials.page-header')
    @endif
    {!! $item->renderBlocks() !!}
    @if ($form)
        <div class="wrap section-gap">@include('partials.form')</div>
    @endif
    @if ($rows = app(App\Tools\Consent::class)->tableFor($item))
        <div class="wrap section-gap">@include('tools.cookie-table', ['categories' => $rows])</div>
    @endif
@endsection
