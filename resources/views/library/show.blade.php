@extends('library.layout')
@section('title', $item['name'])
@section('class', 'ayrinti')

@section('content')
    <aside aria-label="{{ __('Seçenekler') }}">
        @include('library.filter')
        <ul class="satirlar">
            @foreach ($items as $key => $other)
                <li data-oge data-aile="{{ $other['family'] }}" data-metin="{{ $other['name'].' '.$other['description'].' '.$key.' '.$families[$other['family']] }}">
                    <a href="{{ route('twill.kutuphane.show', $key, false) }}" @if ($key === $id) aria-current="page" @endif>
                        @include('library.sketch', ['sketch' => $sketches[$key]])
                        <span>{{ $other['name'] }}<small>{{ $families[$other['family']] }}</small></span>
                    </a>
                </li>
            @endforeach
        </ul>
    </aside>
    <main id="icerik" data-id="{{ $id }}">
        <div class="baslik">
            <div>
                <h1>{{ $item['name'] }}</h1>
                <p>{{ $item['description'] }}</p>
            </div>
            <div class="eylem">
                @if ($item['family'] !== 'block')
                    <button type="button" data-kopyala="{{ $id }}" data-bildir="{{ __('Kimlik kopyalandı: :id', ['id' => $id]) }}"><code>{{ $id }}</code> {{ __('Kimliği kopyala') }}</button>
                @endif
                <button type="button" data-kopyala="{{ route('twill.kutuphane.show', $id) }}" data-bildir="{{ __('Bağlantı kopyalandı.') }}">{{ __('Bağlantıyı kopyala') }}</button>
                @if ($item['family'] !== 'block')
                    <a href="{{ route('twill.kutuphane.builder', [$item['family'] => $id], false) }}">{{ __('Sayfada dene') }}</a>
                @endif
            </div>
        </div>
        @include('library.frame', ['frameTitle' => __(':name önizlemesi', ['name' => $item['name']])])
        @if ($item['family'] !== 'block')
            @if ($missing)
                <p class="eksik">{{ __('Örnek veriyle gösterilen bölüm: :services. Sitenizde görünmesi için adresini tanımlayın:', ['services' => collect($missing)->map(fn ($service) => mb_strtolower($labels[$service]))->join(', ')]) }} <a href="{{ route('twill.ayar.edit', 'entegrasyonlar', false) }}">{{ __('Bağlı servisler') }}</a></p>
            @endif
            <dl class="bilgi">
                <div><dt>{{ __('Beslendiği içerik') }}</dt><dd>{{ $item['content'] }}</dd></div>
                <div><dt>{{ __('Kullandığı alanlar') }}</dt><dd>
                    <ul>@foreach ($item['fields'] as $field)<li>{{ $labels[$field] }}@if (in_array($field, $item['required'], true)) <b>{{ __('gerekli') }}</b>@endif</li>@endforeach</ul>
                </dd></div>
                <div><dt>{{ __('Alan boş kalırsa') }}</dt><dd>{{ $item['empty'] }}</dd></div>
                <div><dt>{{ __('Seçimi kim yapar?') }}</dt><dd>{{ App\Design\Family::from($item['family'])->chosenByEditor() ? __('Yönetici varsayılanı belirler ve editöre açar; editör blokta veya haber sayfasında seçer.') : __('Yönetici, Tema ayarları bölümünde seçer.') }}</dd></div>
            </dl>
        @endif
    </main>
@endsection
