{{--
    Sayfanın iskeleti: üst menü, içerik ve alt bilgi. Site ve yerel katalog aynı
    iskeleti kullanır. header ve footer, kayıt listesinden çözülmüş görünüm adlarıdır.
--}}
@props(['site', 'header' => null, 'footer' => null, 'overlay' => false, 'sticky' => false])
<a href="#icerik" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-70 focus:bg-paper focus:px-4 focus:py-3 focus:text-ink">{{ __('site.skip_to_content') }}</a>
{{ $banner ?? '' }}
<div @class(['relative flex flex-1 flex-col', 'sticky-header' => $sticky])>
    @includeWhen($header, $header ?? '', ['site' => $site, 'overlay' => $overlay])
    <main id="icerik" class="flex-1">{{ $slot }}</main>
    @includeWhen($footer, $footer ?? '', ['site' => $site])
</div>
