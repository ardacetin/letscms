<section class="hero edges overflow-hidden bg-brand text-on-brand">
    <div class="grid lg:min-h-[min(92svh,56rem)] lg:grid-cols-12">
        @if ($hero->image)
            <x-picture :image="$hero->image" sizes="(min-width: 64rem) 58vw, 100vw" eager class="rounded-none! max-lg:aspect-4/5 max-lg:max-h-[70svh] lg:col-span-7 lg:col-start-6 lg:row-start-1 lg:h-full" />
        @endif
        <div class="relative flex flex-col gap-12 px-gutter pb-14 lg:pl-(--edge) lg:col-span-9 lg:col-start-1 lg:row-start-1 lg:justify-between lg:py-16 {{ $hero->image ? 'max-lg:-mt-24' : 'pt-section' }}">
            {{-- Her satır kendi zeminiyle basılır; içteki span harf kuyruklarını alt satırın zemininden üstte tutar. --}}
            <x-ui.heading :as="$hero->tag" :size="$hero->displaySize(40)" class="leading-[1.16]!"><span class="bg-brand box-decoration-clone py-[.02em] pr-[.25em] lg:-ml-[.2em] lg:pl-[.2em]"><span class="relative">{{ $hero->title }}</span></span></x-ui.heading>
            <div class="grid gap-10 {{ $hero->image ? 'lg:w-[calc(100cqi*5/12-var(--edge)-2.5rem)]' : 'lg:w-1/2' }}">
                <div>
                    @if ($hero->text !== '')
                        <p class="max-w-[40ch] text-lead">{{ $hero->text }}</p>
                    @endif
                    @if ($hero->link)
                        <p class="mt-7"><x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button></p>
                    @endif
                </div>
                @if ($hero->articles)
                    <ul class="max-w-md border-t border-current/40">
                        @foreach (array_slice($hero->articles, 0, 3) as $article)
                            <li class="border-b border-current/40"><a href="{{ $article->url }}" class="block py-3.5 leading-snug font-semibold no-underline hover:underline">{{ $article->title }}</a></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</section>
