<div class="grid gap-x-grid gap-y-14 {{ count($articles) > 1 ? 'md:grid-cols-2' : '' }} {{ count($articles) % 3 === 0 ? 'lg:grid-cols-3' : '' }}">
    @foreach ($articles as $article)
        <article class="group relative flex flex-col">
            <div class="flex items-center gap-5">
                @if ($article->author['picture'] ?? null)
                    <x-picture :image="$article->author['picture']" sizes="6rem" class="size-24! shrink-0 rounded-full!" />
                @else
                    <span class="tone {{ $article->category ? 'tone-'.$article->category['tone'] : '' }} type-small grid size-24 shrink-0 place-items-center rounded-full bg-(--tone) text-3xl text-(--on-tone)" aria-hidden="true">{{ $article->author ? $article->initials() : mb_substr($article->label(), 0, 1) }}</span>
                @endif
                <p class="leading-snug">
                    <span class="type-small block text-lg">{{ $article->author['name'] ?? $article->label() }}</span>
                    @if (($article->author['title'] ?? '') !== '')
                        <span class="text-muted">{{ $article->author['title'] }}</span>
                    @endif
                </p>
            </div>
            {{-- Üstteki çentik, başlığı yazarın sözü gibi portreye bağlar. --}}
            <div class="relative mt-6 grow border-t-2 border-ink pt-6 before:absolute before:-top-[calc(.5rem+1px)] before:start-10 before:size-4 before:rotate-45 before:border-t-2 before:border-l-2 before:border-ink before:bg-(--card-ground,var(--color-tint))">
                <{{ $heading }} class="type-small text-2xl leading-tight"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
                @if ($article->summary !== '')
                    <p class="mt-3 text-muted">{{ $article->summary }}</p>
                @endif
                @if ($article->date)
                    <p class="mt-4 text-sm text-muted"><x-ui.date :date="$article->date" /></p>
                @endif
            </div>
        </article>
    @endforeach
</div>
