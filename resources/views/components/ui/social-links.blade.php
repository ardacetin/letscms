{{-- Sosyal hesaplar. Görünüm panelden seçilir: isim, logo veya ikisi; logo tek renk veya kendi renginde. --}}
@props(['site', 'list' => 'space-y-1'])
@if ($site->social && $site->socialStyle === 'name')
    <x-ui.link-list :items="$site->social" :label="__('site.footer.social')" :$list {{ $attributes }} />
@elseif ($site->social)
    @php $named = $site->socialStyle === 'both'; @endphp
    <nav aria-label="{{ __('site.footer.social') }}" {{ $attributes }}>
        <ul class="{{ $named ? $list : '-mx-2.5 flex flex-wrap' }}">
            @foreach ($site->social as $name => $url)
                <li><a @class(['text-link' => $named, 'inline-flex items-center', 'gap-2.5' => $named, 'size-11 justify-center transition-opacity hover:opacity-70' => ! $named]) href="{{ $url }}" rel="noopener">
                    <x-ui.social-icon :network="array_search($name, App\Settings\Sections\General::NETWORKS, true)" :original="$site->socialOriginal" />
                    <span @class(['sr-only' => ! $named])>{{ $name }}</span>
                </a></li>
            @endforeach
        </ul>
    </nav>
@endif
