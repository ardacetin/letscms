{{-- Panelin sol sütunu (App\Panel\Navigation). Açık bölümün sayfaları kendi başlığının altında durur; Twill'in ikinci menü satırına gerek kalmaz. --}}
<nav class="header__nav" aria-label="{{ __('Panel menüsü') }}">
    @include('panel.menu', ['item' => 'header__item', 'every' => false])
</nav>
