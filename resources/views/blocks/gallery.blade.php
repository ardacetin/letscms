{{-- Fotoğraf, büyük hâline giden gerçek bir bağlantıdır; betik yüklenmezse de açılır. --}}
@if ($pictures)
    {{-- Yerleşim, büyük görünümü ve betiğini yalnızca bu işaret varken yükler. --}}
    @php request()->attributes->set('has-gallery', true); @endphp
    <x-ui.section :section="$section ?? null" :wrap="$layout === 'serit' ? 'edges' : 'wrap'">
        @if ($title !== '')
            <x-ui.heading class="mb-8 max-w-[20ch] lg:mb-10 {{ $layout === 'serit' ? 'mx-(--edge)' : '' }}">{{ $title }}</x-ui.heading>
        @endif
        <ul data-gallery @if ($layout === 'serit') tabindex="0" @endif aria-label="{{ $title ?: __('site.gallery.label') }}" @class([
            'gallery-rows' => $layout === 'oranli',
            'grid grid-cols-2 gap-2 sm:grid-cols-3 sm:gap-3 lg:grid-cols-4' => $layout === 'esit',
            'shelf flex scroll-px-(--edge) gap-3 px-(--edge) pb-4' => $layout === 'serit',
            'gap-y-6 sm:gap-y-8' => $captions && $layout !== 'serit',
        ])>
            @foreach ($pictures as $picture)
                @php
                    $ratio = round($picture['width'] / $picture['height'], 3);
                    // Aşırı enli veya boylu fotoğraf satırı bozmasın; büyük görünümde tamamı açılır.
                    $shown = min(2.4, max(0.6, $ratio));
                @endphp
                <li @class(['min-w-0', 'shrink-0' => $layout === 'serit']) @if ($layout !== 'esit') style="--ratio: {{ $shown }}" @endif>
                    <figure>
                        <a href="{{ $picture['src'] }}" class="block overflow-hidden rounded-media" data-photo data-caption="{{ $picture['caption'] }}" data-width="{{ $picture['width'] }}" data-height="{{ $picture['height'] }}"
                           @if ($picture['alt'] === '') aria-label="{{ __('site.gallery.photo', ['number' => $loop->iteration]) }}" @endif>
                            <x-picture :image="$picture" class="gallery-photo {{ $layout === 'esit' ? 'aspect-square' : '' }}"
                                :sizes="$layout === 'esit' ? '(min-width: 64rem) 20rem, (min-width: 40rem) 33vw, 50vw' : '(min-width: 40rem) '.round($shown * 20).'rem, '.($layout === 'serit' ? '80vw' : '100vw')" />
                        </a>
                        @if ($captions && $picture['caption'] !== '')
                            <figcaption class="mt-2 text-sm text-muted">{{ $picture['caption'] }}</figcaption>
                        @endif
                    </figure>
                </li>
            @endforeach
        </ul>
    </x-ui.section>
@endif
