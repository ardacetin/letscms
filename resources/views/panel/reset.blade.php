@extends('panel.layout', ['title' => __('Siteyi sıfırla'), 'lead' => __('Adım :step / 3', ['step' => $step])])

@section('panel')
    @if ($step === 1)
        <h2>{{ __('Emin misiniz?') }}</h2>
        <p>{{ __('Site, ilk kurulduğu güne döner. Şunlar silinir:') }}</p>
        <ul class="pnl-status pnl-section">
            @foreach ($counts as $label => $count)<li>{{ $label }} <span>{{ $count }}</span></li>@endforeach
        </ul>
        <ul class="pnl-list pnl-section">
            <li>{{ __('Logo, renkler, menüler ve bütün site ayarları varsayılana döner.') }}</li>
            <li>{{ __('Bağlı servislerin parolaları ve API anahtarları silinir.') }}</li>
            <li>{{ __('Kullanıcı hesapları, geçmiş, çerez tercihi kayıtları ve yedekler kalır.') }}</li>
        </ul>
    @elseif ($step === 2)
        <h2>{{ __('Gerçekten emin misiniz?') }}</h2>
        <p>{{ __('Ziyaretçiler siteyi hemen boş görür.') }}</p>
        <ul class="pnl-list pnl-section">
            <li>{{ __('Önce yedek alınır. İçeriği, ayarları ve medyayı o yedekten geri yükleyebilirsiniz.') }}</li>
            <li><strong>{{ __('Form yanıtları, servis parolaları ve API anahtarları yedeğe girmez; geri gelmez.') }}</strong> <a href="{{ route('twill.yanitlar.index') }}">{{ __('Yanıtları önce indirin') }}</a></li>
        </ul>
    @else
        <h2>{{ __('Son kez soruyoruz: emin misiniz?') }}</h2>
        <form method="post" action="{{ route('twill.sifirla.run') }}" class="pnl-form pnl-section">
            @csrf @method('delete')
            <label for="ad">{{ __('Onay için sitenin adını yazın: :name', ['name' => $name]) }}</label>
            <input id="ad" name="ad" value="{{ old('ad') }}" autocomplete="off" required>
            <label for="parola">{{ __('Panel parolanız') }}</label>
            <input id="parola" type="password" name="parola" autocomplete="current-password" required>
            <label class="pnl-check"><input type="checkbox" name="medya" value="1" checked> <span>{{ __('Medya dosyalarını da yedeğe ekle (:size). İşareti kaldırırsanız görseller ve belgeler geri gelmez.', ['size' => Illuminate\Support\Number::fileSize($mediaSize, maxPrecision: 1)]) }}</span></label>
            <button class="pnl-button pnl-button--danger">{{ __('Siteyi sıfırla') }}</button>
            <span class="pnl-muted">{{ __('Birkaç dakika sürebilir. Sayfa yenilenene kadar bekleyin.') }}</span>
        </form>
    @endif

    <div class="pnl-actions pnl-section">
        @if ($step < 3)
            <form method="post" action="{{ route('twill.sifirla.agree') }}">@csrf<input type="hidden" name="adim" value="{{ $step }}"><button class="pnl-button pnl-button--danger">{{ $step === 1 ? __('Evet, devam et') : __('Evet, eminim') }}</button></form>
        @endif
        <form method="post" action="{{ route('twill.sifirla.cancel') }}">@csrf<button class="pnl-button">{{ __('Vazgeç') }}</button></form>
    </div>
@endsection
