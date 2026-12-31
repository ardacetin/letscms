@if ($newsletter)
    <section class="wrap section-gap">
        <div class="grid gap-x-20 gap-y-8 border-t border-line pt-10 lg:grid-cols-2 lg:pt-14">
            <div>
                <x-ui.heading class="max-w-[20ch]">{{ $title }}</x-ui.heading>
                @if ($text !== '')
                    <p class="mt-4 max-w-prose whitespace-pre-line text-muted">{{ $text }}</p>
                @endif
            </div>
            <x-ui.newsletter :$id :$newsletter button="mt-4" />
        </div>
    </section>
@endif
