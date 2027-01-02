{{-- Dar ekranda üstteki düğmenin açtığı menü. Sol sütunla aynı liste; alt sayfalar da baştan görünür. --}}
<header class="headerMobile" data-header-mobile>
    <nav class="headerMobile__nav" aria-label="{{ __('Panel menüsü') }}">
        <div class="container">
            <x-twill.partials::navigation.title />
            @include('panel.menu', ['item' => 'mobil__item', 'every' => true])
            @if ($currentUser = auth('twill_users')->user())
                <ul class="header__items mobil__hesap">
                    <li class="mobil__item"><a href="{{ route('twill.users.edit', $currentUser->id) }}">{{ twillTrans('twill::lang.nav.profile') }}</a></li>
                    <li class="mobil__item"><a href="#" data-logout-btn>{{ twillTrans('twill::lang.nav.logout') }}</a></li>
                </ul>
            @endif
        </div>
    </nav>
</header>

<button type="button" class="ham @if (isset($search) && $search) ham--search @endif" data-ham-btn>
    @if ($active_title)<span class="ham__label">{{ $active_title }}</span>@endif
    <span class="btn ham__btn">
        <span class="ham__icon"><span class="ham__line"></span></span>
        <span class="icon icon--close_modal"><svg><title>{{ twillTrans('twill::lang.nav.close-menu') }}</title><use xlink:href="#icon--close_modal"></use></svg></span>
    </span>
</button>
