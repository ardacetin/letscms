{{-- Bir ayar bölümünün Twill formu. Kaydetmek yalnızca taslağı değiştirir. --}}
@extends('twill::layouts.form')

@push('extra_css')
    @vite('resources/panel/panel.css')
@endpush

@section('publisherRows')
    <div class="pnl-aside" v-pre>
        <p class="pnl-aside__state">
            <strong>{{ $hasDraft ? __('Yayımlanmamış taslak var') : __('Yayındaki ayarlar') }}</strong>
            <span>{{ $version > 0 ? __(':version. sürüm yayında.', ['version' => $version]) : __('Henüz yayımlanmadı') }}</span>
        </p>
        @foreach ($notices as $notice)<p class="pnl-aside__notice">{{ $notice }}</p>@endforeach
        <p>{{ $section->description() }}</p>
        @includeIf('panel.aside.'.$section->key())
        <ul>
            <li><a href="{{ route('twill.ayar.yayin', $section->key()) }}">{{ __('Yayın ve sürümler') }}</a></li>
            @if (view()->exists('panel.test.'.$section->key()))<li><a href="{{ route('twill.ayar.yayin', $section->key()) }}#sina">{{ __('Bağlantıyı sına') }}</a></li>@endif
            <li><a href="{{ route('twill.onizleme.cerceve') }}" target="_blank" rel="noopener">{{ __('Kayıtlı taslağı önizle') }}</a></li>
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
                <p><strong>{{ $secret['label'] }}</strong> {{ __('kayıtlı: :mask', ['mask' => $secret['mask']]) }}</p>
                @if ($canPublish)<x-panel-confirm :label="__('Kayıtlı değeri sil')" :text="__('Değer yayından, taslaktan ve eski sürümlerden silinir; bu servis durur. Kaydetmediğiniz değişiklikler de kaybolur.')"><button type="submit" class="pnl-button pnl-button--danger" form="gizli-{{ $name }}">{{ __('Değeri sil') }}</button></x-panel-confirm>@endif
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
