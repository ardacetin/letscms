@extends('panel.layout', ['title' => __('Yedeği geri yükle'), 'lead' => App\Support\SiteTime::local($archive->date())->translatedFormat('j F Y H:i')])

@section('panel')
    @if (! $fits)
        <p class="pnl-note pnl-note--stop" role="alert">{{ __('Yedek başka bir uygulama sürümünde (:version) alınmış ve veritabanı yapısı farklı. Önce o sürümü kurun.', ['version' => __($archive->summary['surum'])]) }}</p>
    @else
        <table class="pnl-table">
            <thead><tr><th scope="col">{{ __('İçerik') }}</th><th scope="col">{{ __('Şimdi') }}</th><th scope="col">{{ __('Yedekte') }}</th></tr></thead>
            <tbody>
                @foreach (['pages' => __('Sayfalar'), 'articles' => __('Haberler ve duyurular'), 'forms' => __('Formlar'), 'redirects' => __('Yönlendirmeler'), 'twill_medias' => __('Görseller'), 'twill_files' => __('Belgeler')] as $table => $label)
                    <tr><th scope="row">{{ $label }}</th><td data-label="{{ __('Şimdi') }}">{{ Illuminate\Support\Facades\DB::table($table)->count() }}</td><td data-label="{{ __('Yedekte') }}">{{ $archive->rows($table) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        <ul class="pnl-list pnl-section">
            <li>{{ __('İçerik ve bütün site ayarları, taslaklar ve sürümlerle birlikte yedekteki hâline döner. Yedekten sonra yazılanlar siteden kalkar.') }}</li>
            <li>{{ __('Önce şimdiki içeriğin yedeği kendiliğinden alınır; vazgeçerseniz onu geri yüklersiniz.') }}</li>
            <li>{{ __('Kullanıcılar, parolalar ve servis anahtarları değişmez.') }}</li>
        </ul>
        <form method="post" action="{{ route('twill.yedekler.restore', $name) }}" class="pnl-form">
            @csrf
            @if ($archive->hasMedia())<label class="pnl-check"><input type="checkbox" name="medya" value="1" checked> <span>{{ __('Eksik veya bozulmuş medya dosyalarını da geri getir. Sonradan eklenen dosyalar silinmez.') }}</span></label>@endif
            <label class="pnl-check"><input type="checkbox" name="onay" value="1" required> <span>{{ __('Şimdiki içeriğin ve ayarların değişeceğini anladım.') }}</span></label>
            <button class="pnl-button pnl-button--main">{{ __('Geri yükle') }}</button>
        </form>
    @endif
    <p><a href="{{ route('twill.yedekler.index') }}">{{ __('Vazgeç') }}</a></p>
@endsection
