@extends('library.layout')
@section('title', __('Sayfa oluştur'))
@section('class', 'olustur')
@php $mayEdit = auth('twill_users')->user()->can('panel', [App\Enums\PanelArea::Appearance, App\Enums\PanelAction::Edit]); $mayPublish = auth('twill_users')->user()->can('panel', [App\Enums\PanelArea::Appearance, App\Enums\PanelAction::Publish]); @endphp

@section('content')
    <main id="icerik" data-olustur data-hazir='@json($presets)'>
        <form class="parcalar" method="post" action="{{ App\Panel\EditGuard::sign('ayar:gorunum', route('twill.kutuphane.apply', absolute: false)) }}" data-parcalar>
            @csrf
            <input type="hidden" name="kimlik"><input type="hidden" name="renk">
            <h1>{{ __('Sayfa oluştur') }}</h1>
            @if ($errors->any())<p class="hata" role="alert">{{ $errors->first() }}</p>@endif
            @foreach (App\Design\Family::cases() as $family)
                <label class="alan">{{ $family->label() }}
                    <select name="{{ $family->value }}">
                        @foreach (array_filter($items, fn ($item) => $item['family'] === $family->value) as $id => $item)
                            <option value="{{ $id }}">{{ $item['name'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <button type="button" class="ikincil" data-sifirla>{{ __('Görünümün önerisine dön') }}</button>

            <details class="acik">
                <summary>{{ __('Editöre açık görünümler') }}</summary>
                <p>{{ __('Editör yalnızca işaretlileri seçebilir. Sayfada seçili olan her zaman açıktır.') }}</p>
                @foreach ([App\Design\Family::Hero, App\Design\Family::Card] as $family)
                    <fieldset>
                        <legend>{{ $family->label() }}</legend>
                        @foreach (array_filter($items, fn ($item) => $item['family'] === $family->value) as $id => $item)
                            <label><input type="checkbox" name="acik[]" value="{{ $id }}"> {{ $item['name'] }}</label>
                        @endforeach
                    </fieldset>
                @endforeach
            </details>

            @if ($mayEdit)
                @if ($mayPublish)<button class="asil" name="yayinla" value="1">{{ __('Uygula ve yayınla') }}</button>@endif
                <button class="{{ $mayPublish ? 'ikincil' : 'asil' }}">{{ __('Taslağa uygula') }}</button>
                <p class="ipucu">{{ __('İçerikler değişmez. Önce kendi sayfalarınızda görmek isterseniz taslağa uygulayıp önizleyin.') }}</p>
                <div class="grup">
                    <label class="alan">{{ __('Ayar grubunun adı') }} <input type="text" name="ad" maxlength="80" placeholder="{{ __('Bahar düzeni') }}" autocomplete="off"></label>
                    <button class="ikincil" formaction="{{ route('twill.kutuphane.preset.store', absolute: false) }}">{{ __('Taslak olarak kaydet') }}</button>
                    <p class="ipucu">{{ __('Grup, "Görünüm" listesine eklenir ve yeniden kullanılabilir. Aynı ad varsa güncellenir.') }}</p>
                </div>
            @endif
        </form>
        @include('library.frame', ['frameTitle' => __('Ana sayfa önizlemesi')])
        @if ($mayEdit)
            @foreach ($looks as $key => $look)
                @if (str_starts_with($key, 'grup-'))
                    <form class="sil" method="post" action="{{ route('twill.kutuphane.preset.destroy', substr($key, 5), false) }}" data-sil="{{ $key }}" hidden>
                        @csrf @method('delete')
                        <button class="ikincil">{{ __('":name" grubunu sil', ['name' => $look->name]) }}</button>
                    </form>
                @endif
            @endforeach
        @endif
    </main>
@endsection
