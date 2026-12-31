@extends('layouts.site')

@section('content')
    @unless ($item->headingComesFromFirstBlock())
        <h1 class="sr-only">{{ $item->title }}</h1>
    @endunless
    {!! $item->renderBlocks() !!}
@endsection
