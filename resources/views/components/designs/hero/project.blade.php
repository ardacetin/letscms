@php
    $details = array_slice($hero->gallery, 0, 2);
    $side = $hero->facts || $details;
    $picture = $hero->wide ?? $hero->image;
@endphp
<section class="hero bg-paper pb-section">
    <div class="grid gap-(--project-gap) [--project-gap:clamp(.5rem,1.2vw,1rem)] {{ $picture && $side ? 'lg:grid-cols-[3fr_1fr]' : '' }}">
        @if ($picture)
            <x-picture :image="$picture" sizes="(min-width: 64rem) 75vw, 100vw" eager class="rounded-none! max-lg:aspect-4/3 lg:h-[min(80svh,50rem)]" />
        @endif
        @if ($side)
            <div class="flex flex-col gap-(--project-gap) lg:max-h-[min(80svh,50rem)]">
                @if ($hero->facts)
                    <dl class="grid grow content-start gap-x-8 gap-y-5 bg-brand p-gutter text-on-brand max-lg:grid-cols-2 {{ $picture ? 'lg:p-8 xl:p-10' : 'lg:grid-cols-4 lg:py-10' }}">
                        @foreach ($hero->facts as $fact)
                            <div><dt class="text-[.9375rem]">{{ $fact['label'] }}</dt><dd class="type-small text-xl leading-snug">{{ $fact['value'] }}</dd></div>
                        @endforeach
                    </dl>
                @endif
                @if ($details)
                    <div class="grid min-h-0 gap-(--project-gap) max-lg:grid-cols-2 lg:grow-3 lg:auto-rows-fr">
                        @foreach ($details as $detail)
                            <x-picture :image="$detail" sizes="(min-width: 64rem) 25vw, 50vw" class="min-h-0 rounded-none! max-lg:aspect-square lg:h-full!" />
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>
    <div class="wrap mt-10 grid gap-x-16 gap-y-6 lg:mt-14 lg:grid-cols-[3fr_2fr]">
        <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()">{{ $hero->title }}</x-ui.heading>
        <div>
            @if ($hero->text !== '')
                <p class="max-w-[52ch] text-lead text-muted">{{ $hero->text }}</p>
            @endif
            @if ($hero->link)
                <p class="mt-7"><x-ui.button :href="$hero->link['url']" tone="brand">{{ $hero->link['label'] }}</x-ui.button></p>
            @endif
        </div>
    </div>
</section>
