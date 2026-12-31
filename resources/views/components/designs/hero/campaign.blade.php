<section class="hero bg-accent text-on-accent">
    <div class="wrap grid gap-x-grid gap-y-10 pt-14 pb-14 lg:pt-20 lg:pb-20">
        <x-ui.heading :as="$hero->tag" :size="$hero->displaySize(44)" class="max-w-[16ch]">{{ $hero->title }}</x-ui.heading>
        <div class="grid {{ $hero->image ? 'lg:grid-cols-[7fr_5fr]' : '' }}">
            @if ($hero->image)
                <x-picture :image="$hero->wide ?? $hero->image" sizes="(min-width: 64rem) 46rem, 92vw" eager class="aspect-video h-full! rounded-none!" />
            @endif
            <div class="flex flex-col justify-between gap-10 bg-brand p-8 text-on-brand sm:p-10 lg:p-12">
                @if ($hero->text !== '')
                    <p class="max-w-[52ch] text-lead">{{ $hero->text }}</p>
                @endif
                <div>
                    @if ($hero->campaign)
                        @php $money = fn (float $amount) => number_format($amount, 0, ',', app()->getLocale() === 'tr' ? '.' : ',').' TL'; @endphp
                        <p class="type-heading tabular-nums">{{ $money($hero->campaign['raised']) }}</p>
                        <div class="mt-4 h-4 bg-on-brand/25" role="img" aria-label="{{ __('site.campaign.progress', ['percent' => $hero->campaign['percent']]) }}"><div class="h-full bg-accent" style="width: {{ $hero->campaign['percent'] }}%"></div></div>
                        <p class="mt-3">{{ __('site.campaign.goal', ['amount' => $money($hero->campaign['goal'])]) }}</p>
                    @endif
                    @if ($hero->link)
                        <p class="mt-8"><x-ui.button :href="$hero->link['url']" class="w-full justify-center py-5! text-xl">{{ $hero->link['label'] }}</x-ui.button></p>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
