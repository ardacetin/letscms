<div class="grid gap-x-grid lg:grid-cols-2 {{ count($articles) === 1 ? 'lg:grid-cols-1!' : '' }}">
    @foreach ($articles as $article)
        <article class="group relative grid grid-cols-[6rem_1fr] items-center gap-5 border-t border-line py-4 sm:grid-cols-[8rem_1fr] sm:gap-6">
            @if ($article->picture)
                <x-picture :image="$article->picture" sizes="8rem" class="aspect-square" />
            @else
                <div class="tone {{ $article->category ? 'tone-'.$article->category['tone'] : '' }} type-small grid aspect-square place-items-center rounded-media bg-(--tone) p-2 text-center text-sm text-(--on-tone)" aria-hidden="true">{{ $article->label() }}</div>
            @endif
            <div>
                <{{ $heading }} class="type-small text-lg leading-snug sm:text-xl"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
                <p class="mt-2 flex flex-wrap gap-x-4 text-sm text-muted"><x-ui.label :item="$article" /><x-ui.date :date="$article->date" /></p>
            </div>
        </article>
    @endforeach
</div>
