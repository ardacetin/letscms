<ul class="border-b border-line">
    @foreach ($articles as $article)
        <li class="group relative grid grid-cols-[4.5rem_1fr] gap-x-6 border-t border-line py-6 sm:grid-cols-[7rem_1fr] sm:gap-x-10 lg:grid-cols-[7rem_5fr_6fr_auto] lg:items-baseline lg:py-8">
            <div class="self-start">
                @if ($article->date)
                    <time datetime="{{ $article->date->toDateString() }}" class="block">
                        <span class="type-title block leading-[.85]! text-brand tabular-nums">{{ $article->date->translatedFormat('d') }}</span>
                        <span class="mt-2 block text-sm font-semibold">{{ $article->date->translatedFormat('M Y') }}</span>
                    </time>
                @endif
            </div>
            <{{ $heading }} class="type-small text-xl leading-snug lg:text-2xl"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
            <p class="col-start-2 mt-2 text-muted lg:col-start-3 lg:mt-0">{{ $article->summary }}</p>
            <x-ui.label :item="$article" class="col-start-2 mt-3 justify-self-start lg:col-start-4 lg:mt-0 lg:justify-self-end" />
        </li>
    @endforeach
</ul>
