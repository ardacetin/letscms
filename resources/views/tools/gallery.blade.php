{{-- Fotoğrafın büyük görünümü. Sayfadaki bütün galeriler aynı pencereyi kullanır. --}}
<dialog id="galeri-penceresi" class="photo-dialog" aria-label="{{ __('site.gallery.label') }}" data-viewer>
    <div class="photo-bar">
        <p role="status"><span data-count dir="ltr" class="tabular-nums"></span> <span data-name class="sr-only"></span></p>
        <button type="button" data-close aria-label="{{ __('site.close') }}"><x-ui.icon name="close" /></button>
    </div>
    <figure>
        <img data-image alt="">
        <figcaption data-text></figcaption>
    </figure>
    <div class="photo-moves">
        <button type="button" data-previous aria-label="{{ __('site.gallery.previous') }}"><x-ui.icon name="previous" /></button>
        <button type="button" data-next aria-label="{{ __('site.gallery.next') }}"><x-ui.icon name="next" /></button>
    </div>
</dialog>
