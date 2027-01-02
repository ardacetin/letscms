@php
    $heading = $title !== '' ? 'h3' : 'h2';
    $look ??= '';
    $centered ??= false;
    $count = count($columns);
    $own = collect($columns)->contains(fn ($column) => ($column['width'] ?? null) !== null);
    $wordless = $columns && collect($columns)->every(fn ($column) => ! ($column['worded'] ?? true));
    // Satırdaki sütun sayısı: beşe kadar tek satır, sonrası dengeli bölünür.
    $across = match (true) { $count <= 5 => $count, $count === 6 => $wordless ? 6 : 3, $count % 5 === 0 => 5, $count % 4 === 0 || $wordless => 4, $count % 3 === 0 => 3, default => 4 };
@endphp
@if ($columns)
    <x-ui.section :section="$section ?? null">
        @if ($title !== '')
            <x-ui.heading class="mb-10 max-w-[20ch] lg:mb-14">{{ $title }}</x-ui.heading>
        @endif
        <div @class([
            'columns', 'columns-own' => $own, 'columns-tight' => $look === 'kart' || $wordless, 'columns-pictures' => $wordless && $count > 2,
            'items-center' => $middle ?? false, 'text-center' => $centered,
        ]) style="--across: {{ $across }}@if ($box ?? null); --box: {{ $box['color'] }}; --box-ink: {{ $box['ink'] }}@endif">
            @foreach ($columns as $column)
                @php $link = $column['link'] ?? null; $labelled = ($link['label'] ?? '') !== ''; $cardLook = $look === 'kart' && $column['picture'] && ! ($column['video'] ?? null); @endphp
                <div @class(['min-w-0', 'column-card' => $cardLook, 'column-box' => $look === 'kutu', 'group relative' => $link && ! $labelled]) @if ($own) style="--span: {{ $column['width'] ?? intdiv(12, min($across, 4)) }}" @endif>
                    @if ($column['video'] ?? null)
                        @php $watch = 'https://www.youtube.com/watch?v='.$column['video']; @endphp
                        <div @class(['mb-5' => $column['worded'] ?? true])>
                            @if ($consent)
                                @include('tools.embed', ['service' => 'youtube', 'url' => 'https://www.youtube-nocookie.com/embed/'.$column['video'], 'link' => $watch, 'title' => $column['title'] ?: 'YouTube', 'picture' => $column['picture']] + $consent)
                            @else
                                <x-ui.watch :video="$column['video']" :picture="$column['picture']" />
                            @endif
                        </div>
                    @elseif ($column['picture'])
                        @php $alone = $link && ! $labelled && $column['title'] === ''; @endphp
                        @if ($alone)<a class="block" href="{{ $link['url'] }}" @if ($column['picture']['alt'] === '') aria-label="{{ $link['url'] }}" @endif>@endif
                        <x-picture :image="$column['picture']" sizes="(min-width: 64rem) {{ $own && ($column['width'] ?? 0) > 6 ? 60 : 40 }}vw, 92vw" @class(['aspect-4/3' => $look === '', 'mb-5' => $look !== 'kart' && ($column['worded'] ?? true), 'bg-transparent' => $look === 'dogal', 'mx-auto' => $look !== '' && ($wordless || $centered)]) :style="$look === '' || $look === 'kart' ? null : 'max-width: min(100%, '.$column['picture']['width'].'px)'" />
                        @if ($alone)</a>@endif
                    @endif
                    @if ($column['worded'] ?? true)
                        <div @class(['column-text' => $cardLook])>
                            @if ($column['title'] !== '')
                                <{{ $heading }} class="type-small mb-3 text-xl leading-snug">@if ($link && ! $labelled)<a class="after:absolute after:inset-0 group-hover:underline" href="{{ $link['url'] }}">{{ $column['title'] }}</a>@else{{ $column['title'] }}@endif</{{ $heading }}>
                            @endif
                            <div @class(['prose', 'mx-auto' => $centered])>{{ $column['html'] }}</div>
                            @if ($labelled)
                                <p class="mt-5"><x-ui.button :href="$link['url']">{{ $link['label'] }}</x-ui.button></p>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </x-ui.section>
@endif
