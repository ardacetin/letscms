{{-- Siteye özel görünüm: ortak "card-stacked" yerine geçer. Diğer siteler ortak kartı kullanır. --}}
<div class="grid gap-px border border-line bg-line sm:grid-cols-2 {{ count($articles) > 2 ? 'lg:grid-cols-3' : '' }} {{ count($articles) === 1 ? 'sm:grid-cols-1!' : '' }}">
    @foreach ($articles as $article)
        <article class="group relative flex flex-col bg-paper">
            <div class="grow p-7">
                <{{ $heading }} class="type-small text-2xl leading-tight"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
                @if ($article->summary !== '')
                    <p class="mt-3 text-muted">{{ $article->summary }}</p>
                @endif
                <p class="mt-5 text-sm font-semibold"><x-ui.date :date="$article->date" /></p>
            </div>
            @if ($article->picture)
                <x-picture :image="$article->picture" sizes="(min-width: 64rem) 25rem, 92vw" class="aspect-video" />
            @endif
        </article>
    @endforeach
</div>
