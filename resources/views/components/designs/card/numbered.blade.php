<ol class="grid gap-x-grid {{ count($articles) > 1 ? 'md:grid-cols-2' : '' }} {{ count($articles) > 4 ? 'lg:grid-cols-3' : '' }}">
    @foreach ($articles as $article)
        <li class="group relative grid grid-cols-[minmax(4.5rem,auto)_1fr] items-start gap-5 border-t-2 border-ink pt-4 pb-9">
            <span class="type-display text-[clamp(4rem,7vw,6.5rem)]! leading-[.85]! text-brand tabular-nums" aria-hidden="true">{{ $loop->iteration }}</span>
            <div class="pt-1">
                <x-ui.label :item="$article" />
                <{{ $heading }} class="type-small mt-1 text-xl leading-snug lg:text-2xl"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
                @if ($article->date)
                    <p class="mt-2 text-sm text-muted"><x-ui.date :date="$article->date" /></p>
                @endif
            </div>
        </li>
    @endforeach
</ol>
