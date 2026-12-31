@php $heading = $title !== '' ? 'h3' : 'h2'; @endphp
@if ($columns)
    <section class="wrap section-gap">
        @if ($title !== '')
            <x-ui.heading class="mb-10 max-w-[20ch] lg:mb-14">{{ $title }}</x-ui.heading>
        @endif
        <div @class(['grid gap-x-10 gap-y-12 lg:gap-x-14', 'md:grid-cols-2' => count($columns) > 1, 'lg:grid-cols-3' => count($columns) === 3, 'xl:grid-cols-4 xl:gap-x-10' => count($columns) === 4])>
            @foreach ($columns as $column)
                <div class="min-w-0">
                    @if ($column['picture'])
                        <x-picture :image="$column['picture']" sizes="(min-width: 48rem) 45vw, 92vw" class="mb-5 aspect-4/3" />
                    @endif
                    @if ($column['title'] !== '')
                        <{{ $heading }} class="type-small mb-3 text-xl leading-snug">{{ $column['title'] }}</{{ $heading }}>
                    @endif
                    <div class="prose">{{ $column['html'] }}</div>
                </div>
            @endforeach
        </div>
    </section>
@endif
