@extends('library.layout')
@section('title', __('Seçenekler'))
@section('class', 'liste')

@section('content')
    <main id="icerik">
        <div class="giris">
            <h1>{{ __('Bir seçenek açın, gerçek bileşeni gerçek genişliğinde inceleyin.') }}</h1>
            <p>{{ __('Dört ailede 43 görünüm ve dört ortak içerik bloğu var. Beğendiklerinizi bir ana sayfada birleştirip sitenizin tema taslağına uygulayabilirsiniz:') }} <a href="{{ route('twill.kutuphane.builder', absolute: false) }}">{{ __('Sayfa oluştur') }}</a></p>
        </div>
        @include('library.filter')
        @foreach ($families as $key => $label)
            <section aria-labelledby="aile-{{ $key }}" data-grup>
                <h2 id="aile-{{ $key }}">{{ $label }}</h2>
                <ul class="kartlar">
                    @foreach (array_filter($items, fn ($item) => $item['family'] === $key) as $id => $item)
                        <li data-oge data-aile="{{ $key }}" data-metin="{{ $item['name'].' '.$item['description'].' '.$id.' '.$label }}">
                            <a href="{{ route('twill.kutuphane.show', $id, false) }}">
                                @include('library.sketch', ['sketch' => $sketches[$id]])
                                <span>{{ $item['name'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </main>
@endsection
