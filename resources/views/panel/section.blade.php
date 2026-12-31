{{-- Bir ayar bölümünün Twill formu. Kaydetmek yalnızca taslağı değiştirir. --}}
@extends('twill::layouts.form')

@push('extra_css')
    @vite('resources/panel/panel.css')
@endpush

@section('publisherRows')
    <div class="pnl-aside" v-pre>
        <p class="pnl-aside__state">
            <strong>{{ $hasDraft ? 'Yayımlanmamış taslak var' : 'Yayındaki ayarlar' }}</strong>
            <span>{{ $version > 0 ? $version.'. sürüm yayında' : 'Henüz yayımlanmadı' }}</span>
        </p>
        <p>{{ $section->description() }}</p>
        <ul>
            <li><a href="{{ route('twill.ayar.yayin', $section->key()) }}">Yayın ve sürümler</a></li>
            @if (view()->exists('panel.test.'.$section->key()))<li><a href="{{ route('twill.ayar.yayin', $section->key()) }}#sina">Bağlantıyı sına</a></li>@endif
            <li><a href="{{ route('twill.onizleme.cerceve') }}" target="_blank" rel="noopener">Kayıtlı taslağı önizle</a></li>
        </ul>
        @if (session('durum'))
            <p role="status">{{ session('durum') }}</p>
        @endif
    </div>
@endsection

@if ($secrets !== [])
    @section('sideFieldsets')
        <div class="pnl-aside pnl-aside--box" v-pre>
            @foreach ($secrets as $name => $secret)
                <p><strong>Kayıtlı {{ mb_strtolower($secret['label']) }}</strong> {{ $secret['mask'] }}</p>
                <button type="submit" class="pnl-button" form="gizli-{{ $name }}">Kayıtlı değeri sil</button>
            @endforeach
        </div>
    @endsection
@endif

@push('extra_js')
    {{-- Vue uygulamasının dışında: silme formları panel formunun içine giremez. --}}
    @foreach ($secrets as $name => $secret)
        <form id="gizli-{{ $name }}" method="post" action="{{ route('twill.ayar.gizli-sil', [$section->key(), $name]) }}" hidden>@csrf</form>
    @endforeach
@endpush
