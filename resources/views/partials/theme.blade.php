{{-- Temanın dosyaları ve site.json içindeki denetlenmiş tema değerleri. --}}
@php $design = app(App\Design\SiteDesign::class); @endphp
@vite([...$design->fontEntries(), app(App\Site\Site::class)->themeEntry(), 'resources/js/site.js'])
@if ($css = $design->css())
    <style>{!! $css !!}</style>
@endif
