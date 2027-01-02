@if ($cards)
    <x-ui.section :section="$section ?? null">
        @if ($title !== '' || $all)
            <div class="mb-10 flex flex-wrap items-baseline justify-between gap-4">
                @if ($title !== '')
                    <x-ui.heading class="max-w-[20ch]">{{ $title }}</x-ui.heading>
                @endif
                @if ($all)
                    <a class="py-2 font-semibold underline" href="{{ $all }}">{{ __('site.entry.all') }}@if ($title !== '')<span class="sr-only">: {{ $title }}</span>@endif</a>
                @endif
            </div>
        @endif
        @include('partials.entry-cards', ['heading' => $title !== '' ? 'h3' : 'h2'])
    </x-ui.section>
@endif
