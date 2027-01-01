{{-- Sitenin adı ve simgesi. Sunucu ortamı yalnızca canlı olmayan kurulumda yazar. --}}
<h1 class="header__title">
    <a href="{{ config('twill.enabled.dashboard') ? route(config('twill.admin_route_name_prefix').'dashboard') : url(config('twill.admin_app_path')) }}">
        <span class="header__mark" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim(config('app.name')), 0, 1)) }}</span>
        <span class="header__name">{{ config('app.name') }}</span>
        @unless (app()->isProduction())<span class="envlabel">{{ app()->environment() }}</span>@endunless
    </a>
</h1>
