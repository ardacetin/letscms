@php
    $status = app(App\Backup\AutoBackup::class)->status();
    $date = fn (int $time) => App\Support\SiteTime::local(Carbon\CarbonImmutable::createFromTimestamp($time))->translatedFormat('j F Y H:i');
@endphp
<p><strong>{{ __('Nereye alınır?') }}</strong><br>{{ __('Sitenin kendi sunucusuna. Ziyaretçiler erişemez. Sunucudaki yeri: :directory', ['directory' => 'storage/app/private/yedekler']) }}</p>
<p><strong>{{ __('Alınınca ne olur?') }}</strong><br>{{ __('Yedekler ekranında listelenir; oradan indirir, geri yükler veya silersiniz. Site çalışmaya devam eder. Bildirim gönderilmez; alınamazsa nedeni aynı ekranda yazar.') }}</p>
<p><strong>{{ __('İçinde ne var?') }}</strong><br>{{ __('Sayfalar, haberler, formlar, yönlendirmeler, site ayarları ve seçerseniz medya. Kullanıcılar, parolalar ve form yanıtları girmez.') }}</p>
<p><strong>{{ __('Son otomatik yedek') }}</strong><br>{{ $status['last'] ? $date($status['last']) : __('Henüz alınmadı.') }}</p>
<p><strong>{{ __('Sıradaki') }}</strong><br>
    @if (! $status['on']){{ __('Otomatik yedek kapalı.') }}
    @elseif ($status['next'] <= time()){{ __('Panelde açılacak ilk sayfadan sonra.') }}
    @else{{ __(':date sonrasında panel ilk açıldığında.', ['date' => $date($status['next'])]) }}@endif
</p>
@if ($problem = app(App\Backup\AutoBackup::class)->problem())<p role="alert"><strong>{{ __('Son otomatik yedek alınamadı:') }}</strong> {{ $problem }}</p>@endif
<p>{{ __('Sunucu kaybına karşı ara sıra bir yedeği bilgisayarınıza indirin.') }}</p>
<p><a href="{{ route('twill.yedekler.index') }}">{{ __('Yedekleri aç') }}</a></p>
