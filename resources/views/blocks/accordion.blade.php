@php $heading = $title !== '' ? 'h3' : 'h2'; @endphp
@if ($rows)
    <x-ui.section :section="$section ?? null" class="{{ $title !== '' ? 'grid gap-x-16 gap-y-8 lg:grid-cols-[1fr_2fr]' : '' }}">
        @if ($title !== '')
            <x-ui.heading class="max-w-[16ch]">{{ $title }}</x-ui.heading>
        @endif
        <div class="max-w-4xl border-t border-line">
            @foreach ($rows as $row)
                <details class="accordion border-b border-line">
                    <summary class="flex min-h-14 items-center justify-between gap-6 py-4">
                        <{{ $heading }} class="type-small text-lg leading-snug">{{ $row['title'] }}</{{ $heading }}>
                        <x-ui.icon name="chevron" />
                    </summary>
                    <div class="prose pt-2 pb-7">{{ $row['html'] }}</div>
                </details>
            @endforeach
        </div>
    </x-ui.section>
@endif
