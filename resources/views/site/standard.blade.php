@extends('layouts.site')

@section('content')
    @include('partials.page-header')
    {!! $item->renderBlocks() !!}
    @if ($form)
        <div class="wrap section-gap">@include('partials.form')</div>
    @endif
    @if ($rows = app(App\Tools\Consent::class)->tableFor($item))
        <div class="wrap section-gap">@include('tools.cookie-table', ['categories' => $rows])</div>
    @endif
@endsection
