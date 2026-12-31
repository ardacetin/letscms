@extends('katalog::yerlesim')
@section('title', 'Sayfa oluştur')
@section('class', 'olustur')

@section('content')
    <main id="icerik" data-olustur data-hazir='@json($presets)'>
        <form class="parcalar" data-parcalar>
            <h1>Sayfa oluştur</h1>
            @foreach (App\Design\Family::cases() as $family)
                <label class="alan">{{ $family->label() }}
                    <select name="{{ $family->value }}">
                        @foreach (array_filter($items, fn ($item) => $item['family'] === $family->value) as $id => $item)
                            <option value="{{ $id }}">{{ $item['name'] }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
            <button type="button" class="ikincil" data-sifirla>Kimliğin önerisine dön</button>

            <details class="acik">
                <summary>Editöre açık görünümler</summary>
                <p>Panelde yalnızca işaretliler listelenir. Sayfada seçili olan her zaman açıktır.</p>
                @foreach ([App\Design\Family::Hero, App\Design\Family::Card] as $family)
                    <fieldset>
                        <legend>{{ $family->label() }}</legend>
                        @foreach (array_filter($items, fn ($item) => $item['family'] === $family->value) as $id => $item)
                            <label><input type="checkbox" name="acik" value="{{ $id }}"> {{ $item['name'] }}</label>
                        @endforeach
                    </fieldset>
                @endforeach
            </details>

            <button type="button" class="asil" data-ayar="{{ route('katalog.settings', absolute: false) }}">Tema ayarlarını kopyala</button>
            <p class="ipucu"><code>{!! str_replace('/', '/<wbr>', e($siteFile)) !!}</code> dosyasındaki <code>"design"</code> bölümünün yerine yapıştırın, ardından <code>php artisan site:check</code> ve <code>npm run build</code> çalıştırın. Katalog hiçbir dosyaya yazmaz.</p>
            <details class="cikti" data-cikti><summary>Ayarları göster</summary><pre tabindex="0"><code></code></pre></details>
        </form>
        @include('katalog::cerceve', ['frameTitle' => 'Ana sayfa önizlemesi'])
    </main>
@endsection
