<ul class="shelf -mx-(--spacing-gutter) flex scroll-px-gutter gap-6 px-gutter pt-1 pb-5 lg:gap-8" @if (count($articles) > 1) tabindex="0" aria-label="{{ __('site.news.shelf') }}" @endif>
    @foreach ($articles as $article)
        <li class="tone {{ $article->category ? 'tone-'.$article->category['tone'] : '' }} group relative isolate flex aspect-3/4 w-[min(78vw,24rem)] shrink-0 flex-col justify-between overflow-hidden {{ $article->picture ? 'bg-black text-white' : 'bg-(--tone) text-(--on-tone)' }}">
            @if ($article->picture)
                <x-picture :image="$article->picture" sizes="24rem" class="absolute inset-0 -z-10 h-full rounded-none!" />
                <div class="absolute inset-0 -z-10 bg-linear-to-b from-black/85 via-black/40 via-55% to-black/55"></div>
            @endif
            <div class="p-6">
                <{{ $heading }} class="type-title text-[clamp(1.75rem,1.4rem+1.2vw,2.5rem)]! leading-[1.05]!"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 focus-visible:outline-none focus-visible:after:outline-3 focus-visible:after:-outline-offset-6 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
            </div>
            <p class="flex items-end justify-between gap-4 p-6 font-semibold">
                <span class="bg-(--tone) px-2.5 py-1 text-(--on-tone)">{{ $article->label() }}</span>
                <x-ui.date :date="$article->date" format="F Y" />
            </p>
        </li>
    @endforeach
</ul>
