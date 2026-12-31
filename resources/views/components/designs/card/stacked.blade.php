<div class="grid gap-x-grid gap-y-12 sm:grid-cols-2 lg:grid-cols-3">
    @foreach ($articles as $article)
        <article class="group relative flex flex-col">
            @if ($article->picture)
                <x-picture :image="$article->picture" sizes="(min-width: 64rem) 25rem, (min-width: 40rem) 45vw, 92vw" class="mb-5 aspect-video" />
            @endif
            <p class="text-sm text-muted">{{ $article->label() }}@if ($article->date), <x-ui.date :date="$article->date" />@endif</p>
            <{{ $heading }} class="mt-2 text-xl font-bold leading-snug"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
            @if ($article->summary !== '')
                <p class="mt-2 text-muted">{{ $article->summary }}</p>
            @endif
        </article>
    @endforeach
</div>
