@extends('panel.layout', ['title' => __('WordPress\'ten aktar'), 'lead' => __(':site okundu. Neyin nereye gideceğini seçin; önerilen seçimler işaretli.', ['site' => $import->site])])

@php
    $chosen = array_replace($chosen, array_intersect_key(old(), $chosen));
    $typeNames = ['page' => __('Sayfalar'), 'post' => __('Yazılar')];
    $otherNames = ['attachment' => __('görsel ve belge'), 'nav_menu_item' => __('menü bağlantısı'), 'wp_navigation' => __('gezinme bloğu'), 'wpcf7_contact_form' => __('Contact Form 7 formu'), 'wpforms' => __('WPForms formu')];
@endphp

@section('panel')
    @if ($import->info['sorun'] ?? null)<p class="pnl-note pnl-note--stop" role="alert">{{ __('Aktarımdan önce yedek alınamadığı için başlanmadı:') }} {{ $import->info['sorun'] }}</p>@endif
    @if ($done)<p class="pnl-note">{{ __(':count kayıt daha önce aktarılmış; onlara dokunulmaz, yalnızca yeniler aktarılır.', ['count' => $done]) }}</p>@endif
    @php $found = collect($otherNames)->filter(fn ($label, $type) => ($others[$type] ?? 0) > 0)->map(fn ($label, $type) => $others[$type].' '.$label); @endphp
    @if ($found->isNotEmpty())<p>{{ __('Bunlar da bulundu ve aktarılacak: :list.', ['list' => $found->implode(', ')]) }}</p>@endif

    <form method="post" action="{{ route('twill.wordpress.start') }}" class="pnl-plan">
        @csrf
        <section class="pnl-section" aria-labelledby="turler">
            <h2 id="turler">{{ __('İçerik türleri') }}</h2>
            <p class="pnl-muted">{{ __('Adını tanımadığınız türler eklentilerden gelir. Ziyaretçinin gördüğü bir içerik değilse "Aktarma" seçin.') }}</p>
            @foreach ($types as $type => $count)
                <div class="pnl-pair"><label for="tur-{{ $loop->index }}">{{ $typeNames[$type] ?? $type }} <span class="pnl-muted">{{ __(':count kayıt', ['count' => $count]) }}</span></label>
                    <select id="tur-{{ $loop->index }}" name="turler[{{ $type }}]" @if ($asPages[$type] ?? 0) aria-describedby="tur-{{ $loop->index }}-not" @endif>
                        @foreach ($targets($type) as $value => $label)<option value="{{ $value }}" @selected(($chosen['turler'][$type] ?? '') === $value)>{{ $label }}</option>@endforeach
                    </select></div>
                @if ($asPages[$type] ?? 0)<p class="pnl-muted" id="tur-{{ $loop->index }}-not">{{ __(':count kaydı daha önce sayfa olarak aktardınız. "Yeni içerik türü" seçerseniz metni, görselleri ve kategorileriyle oraya taşınır; eski adresler yönlenir.', ['count' => $asPages[$type]]) }}</p>@endif
            @endforeach
        </section>

        <section class="pnl-section" aria-labelledby="diller">
            <h2 id="diller">{{ __('Diller') }}</h2>
            <p class="pnl-muted">{{ __('Polylang ve WPML ile yazılmış çeviriler aynı sayfanın dilleri olarak birleşir. Listede olmayan dili önce Genel ayarlar\'da açın, sonra bu ekrana dönün.') }}</p>
            @foreach ($languages as $code)
                <div class="pnl-pair"><label for="dil-{{ $code }}">{{ App\WordPress\Plan::languageName($code) }}</label>
                    <select id="dil-{{ $code }}" name="diller[{{ $code }}]">
                        <option value="">{{ __('Aktarma') }}</option>
                        @foreach (getLocales() as $locale)<option value="{{ $locale }}" @selected(($chosen['diller'][$code] ?? '') === $locale)>{{ App\WordPress\Plan::languageName($locale) }}</option>@endforeach
                    </select></div>
            @endforeach
        </section>

        <section class="pnl-section" aria-labelledby="ozel">
            <h2 id="ozel">{{ __('Özel sayfalar') }}</h2>
            @foreach (['anasayfa' => __('Ana sayfa'), 'haberler' => __('Haber listesi')] as $field => $label)
                <div class="pnl-pair"><label for="{{ $field }}">{{ $label }}</label>
                    @if ($taken[$field])
                        <span id="{{ $field }}">{{ __('Sitede zaten var: :title. Değişmez; eskisi standart sayfa olarak aktarılır.', ['title' => $taken[$field]->title]) }}</span>
                    @else
                        <select id="{{ $field }}" name="{{ $field }}">
                            <option value="">{{ __('Seçilmedi') }}</option>
                            @foreach ($pages as $page)<option value="{{ $page->id }}" @selected((int) $chosen[$field] === $page->id)>{{ $page->title ?: $page->link }}{{ $page->durum === 'publish' ? '' : ' ('.__('taslak').')' }} {{ parse_url((string) $page->link, PHP_URL_PATH) }}</option>@endforeach
                        </select>
                    @endif</div>
            @endforeach
        </section>

        @if ($menus !== [])
            <section class="pnl-section" aria-labelledby="menuler">
                <h2 id="menuler">{{ __('Menüler') }}</h2>
                <p class="pnl-muted">{{ __('Seçtiğiniz menü, o yerdeki bağlantıların yerine geçer. Eski menüye Menüler bölümünün sürümlerinden dönersiniz. Aynı menünün iki dilini aynı yere verin; birleşir.') }}</p>
                @foreach ($menus as $key => $menu)
                    <div class="pnl-pair"><label for="menu-{{ $loop->index }}">{{ $menu['name'] }} <span class="pnl-muted">{{ __(':count bağlantı', ['count' => $menu['count']]) }}</span></label>
                        <select id="menu-{{ $loop->index }}" name="menuler[{{ $key }}]">
                            <option value="">{{ __('Aktarma') }}</option>
                            @foreach (App\Settings\Sections\Menus::PLACES as $place => $label)<option value="{{ $place }}" @selected(($chosen['menuler'][$key] ?? '') === $place)>{{ __($label) }}</option>@endforeach
                        </select></div>
                @endforeach
            </section>
        @endif

        <section class="pnl-section" aria-labelledby="yayin">
            <h2 id="yayin">{{ __('Yayın') }}</h2>
            <fieldset class="pnl-form">
                <legend class="pnl-hidden">{{ __('Yayın durumu') }}</legend>
                <label class="pnl-check"><input type="radio" name="yayin" value="koru" @checked($chosen['yayin'] === 'koru')> <span>{{ __('Eski sitede yayında olan içerik burada da hemen yayımlansın') }}</span></label>
                <label class="pnl-check"><input type="radio" name="yayin" value="taslak" @checked($chosen['yayin'] === 'taslak')> <span>{{ __('Hepsi taslak olsun; gözden geçirip kendim yayımlayayım') }}</span></label>
            </fieldset>
            <div class="pnl-form">
                <label class="pnl-check"><input type="checkbox" name="kimlik" value="1" @checked($chosen['kimlik'])> <span>{{ __('Site adını ve kısa tanıtımı Genel ayarlar taslağına yaz') }}</span></label>
                <label class="pnl-check"><input type="checkbox" name="alanlar" value="1" @checked($chosen['alanlar'])> <span>{{ __('Eklentilerin (ör. ACF) özel alanlarını içerik türlerine aktar: her biri ayrı alan olur') }}</span></label>
                <span class="pnl-muted">{{ __('Özel alanlarda ziyaretçiye gösterilmeyen notlar da olabilir; işaretlerseniz önce taslak olarak aktarın.') }}</span>
            </div>
        </section>

        <div class="pnl-actions pnl-section">
            <button class="pnl-button pnl-button--main">{{ __('Yedek al ve aktarımı başlat') }}</button>
            <button class="pnl-button pnl-button--quiet" form="vazgec">{{ __('Vazgeç') }}</button>
        </div>
    </form>
    <form id="vazgec" method="post" action="{{ route('twill.wordpress.stop') }}">@csrf @method('delete')</form>
@endsection
