@php $html = App\Support\RichText::render($text('text')); @endphp
@if ($html->toHtml() !== '')
    <div class="wrap section-gap"><div class="prose">{{ $html }}</div></div>
@endif
