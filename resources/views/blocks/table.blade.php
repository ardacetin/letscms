@if ($table->toHtml() !== '')
    <section class="wrap section-gap">
        @if ($title !== '')
            <x-ui.heading class="mb-8 max-w-[24ch]">{{ $title }}</x-ui.heading>
        @endif
        <div class="prose max-w-none">{{ $table }}</div>
        @if ($note !== '')
            <p class="mt-4 max-w-prose text-sm text-muted">{{ $note }}</p>
        @endif
    </section>
@endif
