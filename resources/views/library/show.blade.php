@extends('library.layout')
@section('title', $item['name'])
@section('class', 'ayrinti')

@section('content')
    <aside aria-label="Seçenekler">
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
                    <button type="button" data-kopyala="{{ $id }}" data-bildir="Kimlik kopyalandı: {{ $id }}"><code>{{ $id }}</code> Kimliği kopyala</button>
                @endif
                <button type="button" data-kopyala="{{ route('twill.kutuphane.show', $id) }}" data-bildir="Bağlantı kopyalandı.">Bağlantıyı kopyala</button>
                @if ($item['family'] !== 'block')
                    <a href="{{ route('twill.kutuphane.builder', [$item['family'] => $id], false) }}">Sayfada dene</a>
                @endif
            </div>
        </div>
        @include('library.frame', ['frameTitle' => $item['name'].' önizlemesi'])
        @if ($item['family'] !== 'block')
            @if ($missing)
                <p class="eksik">Bu görünümün {{ collect($missing)->map(fn ($service) => mb_strtolower($labels[$service]))->join(', ', ' ve ') }} bölümü örnek veriyle gösteriliyor. Sitenizde görünmesi için <a href="{{ route('twill.ayar.edit', 'entegrasyonlar', false) }}">Bağlı servisler</a> bölümünde adresini tanımlayın.</p>
            @endif
            <dl class="bilgi">
                <div><dt>Beslendiği içerik</dt><dd>{{ $item['content'] }}</dd></div>
                <div><dt>Kullandığı alanlar</dt><dd>
                    <ul>@foreach ($item['fields'] as $field)<li>{{ $labels[$field] }}@if (in_array($field, $item['required'], true)) <b>gerekli</b>@endif</li>@endforeach</ul>
                </dd></div>
                <div><dt>Alan boş kalırsa</dt><dd>{{ $item['empty'] }}</dd></div>
                <div><dt>Seçimi kim yapar?</dt><dd>{{ App\Design\Family::from($item['family'])->chosenByEditor() ? 'Yönetici varsayılanı belirler ve editöre açar; editör blokta veya haber sayfasında seçer.' : 'Yönetici, Tema ayarları bölümünde seçer.' }}</dd></div>
            </dl>
        @endif
    </main>
@endsection
