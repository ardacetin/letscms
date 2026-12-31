@php
    $picture = $article->picture('cover', [400, 640, 960]);
    $date = $article->publish_start_date;
    $heading ??= 'h2';
@endphp
<article class="group relative flex flex-col">
    @if ($picture)
        <x-picture :image="$picture" sizes="(min-width: 64rem) 25rem, (min-width: 40rem) 45vw, 92vw" class="mb-5 aspect-video" />
    @endif
    <p class="text-sm text-muted">
        {{ $article->typeEnum()->publicLabel() }}@if ($date), <time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('j F Y') }}</time>@endif
    </p>
    <{{ $heading }} class="mt-2 text-xl font-bold leading-snug">
        <a href="{{ $urls->article($article, app()->getLocale()) }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a>
    </{{ $heading }}>
    @if ($article->summary)
        <p class="mt-2 text-muted">{{ $article->summary }}</p>
    @endif
</article>
