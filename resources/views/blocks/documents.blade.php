@php $heading = $title !== '' ? 'h3' : 'h2'; @endphp
@if ($documents)
    <x-ui.section :section="$section ?? null">
        @if ($title !== '')
            <x-ui.heading class="mb-8 max-w-[20ch] lg:mb-10">{{ $title }}</x-ui.heading>
        @endif
        <ul class="max-w-4xl border-t border-line">
            @foreach ($documents as $document)
                <li class="group relative flex items-start gap-x-5 border-b border-line py-6">
                    <x-ui.icon name="document" class="mt-0.5 size-6 text-muted" />
                    <div class="min-w-0 flex-1">
                        <{{ $heading }} class="text-lg font-bold leading-snug">
                            <a class="underline decoration-line underline-offset-4 after:absolute after:inset-0 group-hover:decoration-current" href="{{ $document['file']['url'] }}" @if ($document['file']['language']) hreflang="{{ $document['file']['language'] }}" @endif>{{ $document['title'] }}</a>
                        </{{ $heading }}>
                        @if ($document['text'] !== '')
                            <p class="mt-1.5 max-w-prose text-muted">{{ $document['text'] }}</p>
                        @endif
                        <p class="mt-1.5 text-sm text-muted">{{ $document['file']['type'] }}, {{ $document['file']['size'] }}@if ($document['file']['language']), <span lang="{{ $document['file']['language'] }}">{{ trans('site.language_name', [], $document['file']['language']) }}</span>@endif</p>
                    </div>
                </li>
            @endforeach
        </ul>
    </x-ui.section>
@endif
