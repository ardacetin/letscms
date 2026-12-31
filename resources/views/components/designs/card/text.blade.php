<div class="grid gap-x-grid gap-y-10 sm:grid-cols-2 {{ count($articles) === 1 ? 'sm:grid-cols-1!' : '' }} {{ count($articles) % 3 === 0 ? 'lg:grid-cols-3' : (count($articles) > 3 ? 'lg:grid-cols-4' : '') }}">
    @foreach ($articles as $article)
        <article class="tone {{ $article->category ? 'tone-'.$article->category['tone'] : '' }} group relative border-t-8 border-(--tone) pt-4">
            <p class="text-sm font-bold text-(--tone)">{{ $article->label() }}</p>
            <{{ $heading }} class="type-small mt-2 text-2xl leading-tight"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
            @if ($article->summary !== '')
                <p class="mt-4 max-w-[60ch] text-muted">{{ $article->summary }}</p>
            @endif
            @if ($article->date)
                <p class="mt-4 text-sm font-semibold"><x-ui.date :date="$article->date" /></p>
            @endif
        </article>
    @endforeach
</div>
