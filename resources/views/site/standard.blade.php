@extends('layouts.site')

@section('content')
    @include('partials.page-header')
    {!! $item->renderBlocks() !!}
@endsection
