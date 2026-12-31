@php [$lead, $rest] = [$articles[0], array_slice($articles, 1)]; @endphp
<div class="space-y-[calc(var(--spacing-grid)*1.25)]">
    <article class="group relative grid items-center bg-brand text-on-brand {{ $lead->picture ? 'lg:grid-cols-12' : '' }}">
        @if ($lead->picture)
            <x-picture :image="$lead->picture" sizes="(min-width: 64rem) 48rem, 92vw" class="aspect-video h-full! rounded-none! lg:col-span-7 lg:aspect-4/3" />
        @endif
        <div class="p-7 sm:p-10 lg:p-12 {{ $lead->picture ? 'lg:col-span-5' : '' }}">
            <p class="flex flex-wrap gap-x-4 font-semibold"><span>{{ $lead->label() }}</span><x-ui.date :date="$lead->date" /></p>
            <{{ $heading }} class="type-heading mt-3"><a href="{{ $lead->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $lead->title }}</a></{{ $heading }}>
            @if ($lead->summary !== '')
                <p class="mt-5 max-w-[60ch]">{{ $lead->summary }}</p>
            @endif
        </div>
    </article>
    @if ($rest)
        <div class="grid gap-x-grid gap-y-8 sm:grid-cols-2 {{ match (true) { count($rest) % 3 === 0 => 'lg:grid-cols-3', count($rest) % 5 === 0 => 'lg:grid-cols-5', count($rest) > 2 => 'lg:grid-cols-4', default => '' } }}">
            @foreach ($rest as $article)
                <article class="group relative">
                    <x-ui.label :item="$article" />
                    <{{ $heading }} class="type-small mt-1 text-xl leading-snug"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></{{ $heading }}>
                    @if ($article->date)
                        <p class="mt-2 text-sm text-muted"><x-ui.date :date="$article->date" /></p>
                    @endif
                </article>
            @endforeach
        </div>
    @endif
</div>
