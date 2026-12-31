@php $count = count($articles); @endphp
<div class="grid gap-[calc(var(--spacing-grid)/2)] sm:grid-cols-2 {{ $count === 1 ? 'sm:grid-cols-1!' : ($count % 3 === 0 || $count > 4 ? 'lg:grid-cols-3' : '') }}">
    @foreach ($articles as $article)
        <article class="tone {{ $article->category ? 'tone-'.$article->category['tone'] : '' }} group relative isolate flex flex-col justify-end overflow-hidden rounded-media {{ $count === 1 ? 'min-h-[26rem] lg:min-h-[36rem]' : 'aspect-4/5' }} {{ $article->picture ? 'bg-black text-white' : 'bg-(--tone) text-(--on-tone)' }}">
            @if ($article->picture)
                <x-picture :image="$article->picture" :sizes="$count === 1 ? '92vw' : '(min-width: 64rem) 26rem, (min-width: 40rem) 46vw, 92vw'" class="absolute inset-0 -z-10 h-full" />
                <div class="absolute inset-0 -z-10 bg-linear-to-t from-black/90 via-black/45 via-45% to-black/0 to-80%"></div>
            @endif
            <div class="p-6 lg:p-7">
                <p class="flex flex-wrap gap-x-4 text-sm font-semibold"><span>{{ $article->label() }}</span><x-ui.date :date="$article->date" /></p>
                <{{ $heading }} class="type-small mt-2 text-2xl leading-tight lg:text-[1.75rem]"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 after:rounded-media focus-visible:outline-none focus-visible:after:outline-3 focus-visible:after:-outline-offset-6 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
            </div>
        </article>
    @endforeach
</div>
