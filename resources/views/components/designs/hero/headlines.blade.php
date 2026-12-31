@php
    $lead = $hero->articles[0] ?? null;
    $rest = array_slice($hero->articles, 1, 4);
    $sub = $hero->tag === 'h1' ? 'h2' : 'h3';
@endphp
<section class="hero wrap pt-8 pb-section lg:pt-10">
    <div class="mb-6 flex flex-wrap items-baseline justify-between gap-x-10 gap-y-2 border-b-4 border-ink pb-4">
        <x-ui.heading :as="$hero->tag" :size="$lead ? 'type-heading' : 'type-title'">{{ $hero->title }}</x-ui.heading>
        @if ($hero->text !== '')
            <p class="text-muted">{{ $hero->text }}</p>
        @endif
    </div>
    @if ($lead)
        <div class="grid gap-grid {{ $rest ? 'lg:grid-cols-[2fr_1fr]' : '' }}">
            <article class="group relative {{ $rest || ! $lead->picture ? '' : 'grid gap-grid lg:grid-cols-[2fr_1fr]' }}">
                @if ($lead->picture)
                    <x-picture :image="$lead->picture" sizes="(min-width: 64rem) 52rem, 92vw" eager class="aspect-video" />
                @endif
                <div class="{{ $lead->picture && $rest ? 'mt-5' : '' }}">
                    <p class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[.9375rem] text-muted"><x-ui.label :item="$lead" solid /><x-ui.date :date="$lead->date" /></p>
                    <x-ui.heading :as="$sub" size="type-title" class="mt-3"><a href="{{ $lead->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $lead->title }}</a></x-ui.heading>
                    @if ($lead->summary !== '')
                        <p class="mt-4 max-w-[62ch] text-lead text-muted">{{ $lead->summary }}</p>
                    @endif
                </div>
            </article>
            @if ($rest)
                <div class="divide-y divide-line max-lg:border-t max-lg:border-line lg:border-l lg:border-line lg:pl-grid">
                    @foreach ($rest as $article)
                        <article class="group relative grid grid-cols-[1fr_auto] gap-x-5 py-5 lg:first:pt-0">
                            <div>
                                <x-ui.label :item="$article" />
                                <x-ui.heading :as="$sub" size="type-small" class="mt-1 text-xl leading-snug"><a href="{{ $article->url }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $article->title }}</a></x-ui.heading>
                            </div>
                            @if ($article->picture)
                                <x-picture :image="$article->picture" sizes="7rem" class="size-20! sm:size-28!" />
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</section>
