{{-- Arama ve aile süzgeci; liste ve ayrıntı sayfası aynı parçayı kullanır. --}}
<form class="suzgec" role="search" data-suzgec>
    <label for="ara" class="gizli">{{ __('Seçeneklerde ara') }}</label>
    <input id="ara" type="search" name="ara" placeholder="{{ __('Ara: bağış, manşet, tarih…') }}" autocomplete="off">
    <fieldset>
        <legend class="gizli">{{ __('Aile') }}</legend>
        @foreach (['' => __('Tümü')] + $families as $key => $label)
            <label><input type="radio" name="aile" value="{{ $key }}" @checked($key === '')><span>{{ $label }} <small>{{ $key === '' ? count($items) : count(array_filter($items, fn ($item) => $item['family'] === $key)) }}</small></span></label>
        @endforeach
    </fieldset>
    <p class="sonuc" role="status" data-sonuc></p>
</form>
