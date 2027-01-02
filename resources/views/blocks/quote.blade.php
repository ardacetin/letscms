@php $single = count($quotes) === 1; @endphp
@if ($quotes)
    <x-ui.section :section="$section ?? null">
        @if ($title !== '')
            <x-ui.heading class="mb-10 max-w-[20ch] lg:mb-14">{{ $title }}</x-ui.heading>
        @endif
        <div @class(['grid gap-x-14 gap-y-12 md:grid-cols-2' => ! $single, 'xl:grid-cols-3' => count($quotes) % 3 === 0])>
            @foreach ($quotes as $quote)
                <figure @class(['flex flex-col', 'quote-single' => $single, 'border-t-2 border-brand pt-6' => ! $single])>
                    <blockquote class="{{ match (true) { ! $single => 'text-lead', mb_strlen($quote['text']) > 160 => 'text-lead font-semibold', default => 'type-heading' } }} whitespace-pre-line text-pretty before:content-[open-quote] after:content-[close-quote]">{{ $quote['text'] }}</blockquote>
                    @if ($quote['name'] !== '' || $quote['role'] !== '')
                        <figcaption class="mt-6 flex items-center gap-4 {{ $single ? 'lg:mt-8' : 'md:mt-auto md:pt-6' }}">
                            @if ($quote['picture'])
                                <x-picture :image="array_replace($quote['picture'], ['alt' => ''])" sizes="4rem" class="size-16 shrink-0 rounded-full" />
                            @endif
                            <span class="min-w-0">
                                @if ($quote['name'] !== '')<span class="block font-semibold">{{ $quote['name'] }}</span>@endif
                                @if ($quote['role'] !== '')<span class="block text-muted">{{ $quote['role'] }}</span>@endif
                            </span>
                        </figcaption>
                    @endif
                </figure>
            @endforeach
        </div>
    </x-ui.section>
@endif
