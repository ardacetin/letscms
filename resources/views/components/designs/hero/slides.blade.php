<section class="hero bg-paper pb-section" @if (count($hero->slides) > 1) data-slides role="group" aria-roledescription="{{ __('site.slides.region') }}" aria-label="{{ $hero->title }}" @endif>
    <div class="wrap flex flex-wrap items-end justify-between gap-x-16 gap-y-6 py-10 lg:py-14">
        <div>
            <x-ui.heading :as="$hero->tag" :size="$hero->titleSize()" class="max-w-[20ch]">{{ $hero->title }}</x-ui.heading>
            @if ($hero->text !== '')
                <p class="mt-4 max-w-[56ch] text-lead text-muted">{{ $hero->text }}</p>
            @endif
        </div>
        @if (count($hero->slides) > 1)
            {{-- Betik yüklenmezse düğmeler görünmez; şerit yine kaydırılabilir. --}}
            <div data-controls hidden class="flex items-center gap-3 [&[hidden]]:hidden">
                <p data-status role="status" dir="ltr" class="me-3 text-lead tabular-nums"></p>
                <button type="button" aria-label="{{ __('site.slides.previous') }}" class="grid size-14 cursor-pointer place-items-center rounded-control bg-brand text-on-brand disabled:cursor-default disabled:bg-tint disabled:text-muted"><x-ui.icon name="previous" /></button>
                <button type="button" aria-label="{{ __('site.slides.next') }}" class="grid size-14 cursor-pointer place-items-center rounded-control bg-brand text-on-brand disabled:cursor-default disabled:bg-tint disabled:text-muted"><x-ui.icon name="next" /></button>
            </div>
        @endif
    </div>
    @if ($hero->slides)
        <ul data-track tabindex="0" aria-label="{{ $hero->title }}" class="shelf flex scroll-px-gutter gap-4 px-gutter pb-4 lg:gap-6">
            @foreach ($hero->slides as $slide)
                <li class="group relative shrink-0 {{ count($hero->slides) > 1 ? 'w-[86%] lg:w-[72%]' : 'w-full' }}">
                    <x-picture :image="$slide['picture']" sizes="(min-width: 64rem) 72vw, 86vw" :eager="$loop->first" class="aspect-4/3 lg:aspect-21/10" />
                    <div class="mt-5 grid gap-x-12 gap-y-2 lg:grid-cols-[2fr_3fr]">
                        <x-ui.heading as="h2" size="type-small" class="text-2xl leading-tight lg:text-3xl">
                            @if ($slide['link'])<a href="{{ $slide['link']['url'] }}" class="no-underline after:absolute after:inset-0 group-hover:underline">{{ $slide['title'] }}</a>@else{{ $slide['title'] }}@endif
                        </x-ui.heading>
                        @if ($slide['text'] !== '')
                            <p class="max-w-[60ch] text-muted">{{ $slide['text'] }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
