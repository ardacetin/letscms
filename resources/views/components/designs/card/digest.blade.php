<div class="space-y-[calc(var(--spacing-grid)/2)]">
    @foreach ($articles as $article)
        <article class="tone {{ $article->category ? 'tone-'.$article->category['tone'] : '' }} group relative grid bg-paper md:grid-cols-[11rem_1fr] {{ $article->picture ? 'lg:grid-cols-[13rem_1fr_19rem]' : 'lg:grid-cols-[13rem_1fr]' }}">
            <p class="flex justify-between gap-4 bg-(--tone) px-5 py-3 text-(--on-tone) md:flex-col md:py-6">
                <span class="type-small text-lg">{{ $article->label() }}</span>
                <x-ui.date :date="$article->date" class="text-sm font-semibold max-md:self-center" />
            </p>
            <div class="px-5 py-6 lg:px-9 lg:py-8">
                <{{ $heading }} class="type-small text-2xl leading-tight"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
                @if ($article->summary !== '')
                    <p class="mt-3 max-w-[68ch] text-muted">{{ $article->summary }}</p>
                @endif
            </div>
            @if ($article->picture)
                <x-picture :image="$article->picture" sizes="(min-width: 64rem) 19rem, 92vw" class="aspect-video h-full! rounded-none! max-md:order-first md:col-span-2 md:max-lg:hidden lg:col-span-1 lg:aspect-4/3" />
            @endif
        </article>
    @endforeach
</div>
