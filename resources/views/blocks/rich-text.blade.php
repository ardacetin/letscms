@php $measure ??= ''; @endphp
@if ($html->toHtml() !== '')
    <x-ui.section :section="$section ?? null" as="div"><div @class(['prose', 'max-w-none' => $measure === 'genis', 'mx-auto text-center' => $measure === 'orta'])>{{ $html }}</div></x-ui.section>
@endif
