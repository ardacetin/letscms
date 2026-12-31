@php $event = $hero->event; @endphp
<section class="hero bg-tint">
    <div class="wrap grid gap-x-16 gap-y-10 py-section {{ $event ? 'lg:grid-cols-[minmax(16rem,1fr)_2fr]' : '' }}">
        @if ($event)
            <div class="relative isolate flex flex-col justify-end self-start overflow-hidden bg-brand p-8 text-on-brand lg:min-h-[30rem] lg:p-10">
                @if ($hero->image)
                    <x-picture :image="$hero->image" sizes="28rem" eager class="absolute inset-0 -z-20 h-full rounded-none!" />
                    <div class="absolute inset-0 -z-10 bg-brand/80"></div>
                @endif
                <p class="type-display text-[clamp(7rem,14vw,12rem)]! leading-[.8]! tabular-nums" aria-hidden="true">{{ $event['start']->translatedFormat('j') }}</p>
                <p class="type-heading mt-6" aria-hidden="true">{{ $event['start']->translatedFormat('F Y') }}</p>
                <x-ui.date :date="$event['start']" class="sr-only" />
            </div>
        @endif
        <div class="flex flex-col justify-between gap-12">
            <div>
                <x-ui.heading :as="$hero->tag" :size="$hero->displaySize(32)">{{ $hero->title }}</x-ui.heading>
                @if ($hero->text !== '')
                    <p class="mt-7 max-w-[56ch] text-lead">{{ $hero->text }}</p>
                @endif
            </div>
            <div class="flex flex-wrap items-end justify-between gap-x-12 gap-y-8 border-t-2 border-ink pt-6">
                @if ($event)
                    <dl class="flex flex-wrap gap-x-12 gap-y-5">
                        <div>
                            <dt class="text-muted">{{ __('site.event.time') }}</dt>
                            <dd class="text-lead font-bold">{{ $event['start']->translatedFormat('l') }}, {{ $event['start']->format('H.i') }}@if ($event['end'])@if ($event['end']->isSameDay($event['start'])) - {{ $event['end']->format('H.i') }}@else - {{ $event['end']->translatedFormat('j F, H.i') }}@endif @endif</dd>
                        </div>
                        @if ($event['place'] !== '')
                            <div><dt class="text-muted">{{ __('site.event.place') }}</dt><dd class="text-lead font-bold">{{ $event['place'] }}</dd></div>
                        @endif
                    </dl>
                @endif
                @if ($event && $event['past'])
                    <p class="font-semibold">{{ __('site.event.past') }}</p>
                @elseif ($hero->link)
                    <x-ui.button :href="$hero->link['url']">{{ $hero->link['label'] }}</x-ui.button>
                @endif
            </div>
        </div>
    </div>
</section>
