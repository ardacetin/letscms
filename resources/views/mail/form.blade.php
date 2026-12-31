@if ($intro !== ''){!! $intro !!}

@endif
@foreach ($answers as $answer)
{!! $answer['label'] !!}: {!! str_contains($answer['value'], "\n") || mb_strlen($answer['value']) > 80 ? "\n".$answer['value'] : $answer['value'] !!}
@endforeach
@if ($language)
{!! $language !!}
@endif
@if ($footer !== '')

--
{!! $footer !!}
@endif
