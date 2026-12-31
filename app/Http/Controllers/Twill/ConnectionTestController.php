<?php

namespace App\Http\Controllers\Twill;

use App\Assistant\Assistant;
use App\Assistant\AssistantException;
use App\Mail\Services\MailServiceException;
use App\Newsletter\Newsletter;
use App\Newsletter\NewsletterException;
use App\Settings\ConsentServices;
use App\Settings\MailTransport;
use App\Settings\Secrets;
use App\Settings\Settings;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Yönetici istediğinde sunucudan yapılan bağlantı denemeleri. Ziyaretçi verisi gitmez. */
class ConnectionTestController
{
    public function __construct(private readonly Settings $settings) {}

    public function __invoke(string $service): RedirectResponse
    {
        $content = $this->settings->draft('entegrasyonlar') ?? $this->settings->live('entegrasyonlar');

        if (isset(Newsletter::SERVICES[$service])) {
            return $this->newsletter($service, $content);
        }

        abort_unless(isset(ConsentServices::LABELS[$service]), 404);

        $id = (string) ($content[$service.'_id'] ?? '');
        $label = ConsentServices::LABELS[$service];
        $back = redirect()->route('twill.ayar.yayin', 'entegrasyonlar');

        if ($service === 'meta') {
            return $back->withErrors(['sina' => __('Meta Pixel kimliği buradan doğrulanamaz: Meta, geçersiz kimliğe de aynı dosyayı verir. Yayımladıktan sonra Meta Etkinlik Yöneticisi’nden bakın.')]);
        }

        if ($id === '' && $service !== 'youtube') {
            return $back->withErrors(['sina' => __(':label için önce kimliği yazıp taslağı kaydedin.', ['label' => $label])]);
        }

        $url = match ($service) {
            'ga4' => 'https://www.googletagmanager.com/gtag/js?id='.rawurlencode($id),
            'gtm' => 'https://www.googletagmanager.com/gtm.js?id='.rawurlencode($id),
            'youtube' => 'https://www.youtube-nocookie.com/',
            'maps' => $id,
        };

        try {
            $response = Http::timeout(8)->withoutRedirecting()->get($url);
        } catch (HttpClientException) {
            return $back->withErrors(['sina' => __(':label sunucusuna ulaşılamadı. Sunucunun dış bağlantı izinlerini denetleyin.', ['label' => $label])]);
        }

        return $response->successful()
            ? $back->with('durum', __(':label yanıt verdi. Verinin doğru hesaba düştüğünü sağlayıcının kendi panelinden doğrulayın.', ['label' => $label]))
            : $back->withErrors(['sina' => __(':label bu kimliği kabul etmedi (yanıt kodu :status). Kimliği denetleyin.', ['label' => $label, 'status' => $response->status()])]);
    }

    /** Kayıtlı anahtarla listeleri okur; kimseyi kaydetmez. */
    private function newsletter(string $service, array $content): RedirectResponse
    {
        $back = redirect()->route('twill.ayar.yayin', 'entegrasyonlar');
        $label = Newsletter::NAMES[$service];

        if (! Secrets::exists($content[$service.'_key'])) {
            return $back->withErrors(['sina' => __(':service için API anahtarını yazıp taslağı kaydedin.', ['service' => $label])]);
        }

        try {
            $lists = Newsletter::service($service, $content)->lists();
        } catch (NewsletterException $exception) {
            return $back->withErrors(['sina' => $exception->status === null
                ? __(':service adresine ulaşılamadı. Sunucunun dış bağlantı izinlerini denetleyin.', ['service' => $label])
                : __(':service anahtarı kabul etmedi (yanıt kodu :status). Anahtarı denetleyin.', ['service' => $label, 'status' => $exception->status])]);
        }

        return $back->with('durum', $lists === []
            ? __(':service bağlantısı çalışıyor ama hesapta liste yok.', ['service' => $label])
            : __(':service bağlantısı çalışıyor. Listeler ve kimlikleri: :lists', ['service' => $label, 'lists' => collect($lists)->map(fn (string $name, string|int $id) => "$name ($id)")->implode(', ')]));
    }

    /** Taslaktaki anahtarı ve model adını, metin ürettirmeden dener. */
    public function assistant(): RedirectResponse
    {
        $content = $this->settings->draft('yapay-zeka') ?? $this->settings->live('yapay-zeka');
        $back = redirect()->route('twill.ayar.yayin', 'yapay-zeka');
        $service = Assistant::service($content);

        if (! Secrets::exists($content[$content['provider'].'_key'])) {
            return $back->withErrors(['sina' => __(':service için API anahtarını yazıp taslağı kaydedin.', ['service' => $service->name()])]);
        }

        try {
            $service->check();
        } catch (AssistantException $exception) {
            return $back->withErrors(['sina' => $exception->advice()]);
        }

        return $back->with('durum', __(':service bağlantısı çalışıyor; :model modeli kullanılabiliyor. Bakiyeyi :service panelinden denetleyin.', ['service' => $service->name(), 'model' => $service->model]));
    }

    public function mail(Request $request, MailTransport $transport): RedirectResponse
    {
        $user = $request->user('twill_users');
        $back = redirect()->route('twill.ayar.yayin', 'eposta');

        try {
            Mail::raw(__('Bu ileti, panelden istenen gönderim denemesidir.'), fn (Message $message) => $message
                ->to($user->email)->subject(__(':name: deneme e-postası', ['name' => $this->settings->live('genel')['name']])));
        } catch (MailServiceException $exception) {
            return $back->withErrors(['sina' => match (true) {
                $exception->status === null => __(':service adresine ulaşılamadı. Sunucunun dış bağlantı izinlerini denetleyin.', ['service' => $exception->service]),
                in_array($exception->status, [401, 403], true) => __(':service anahtarı veya gönderici adresini kabul etmedi (yanıt kodu :status). Anahtarın gönderim yetkisini ve alan adının serviste doğrulandığını denetleyin.', ['service' => $exception->service, 'status' => $exception->status]),
                $exception->status === 429 => __(':service gönderim sınırınızın dolduğunu bildirdi. Hesabınızın kotasını denetleyin.', ['service' => $exception->service]),
                default => __(':service iletiyi kabul etmedi (yanıt kodu :status). Gönderici adresinin alan adını serviste doğrulayın.', ['service' => $exception->service, 'status' => $exception->status]),
            }]);
        } catch (Throwable $exception) {
            // Hata metni sunucu adresi ve kullanıcı adı taşıyabilir; ekrana ve kayda türü yazılır.
            report(new \RuntimeException(__('Deneme e-postası gönderilemedi: :class', ['class' => $exception::class])));

            return $back->withErrors(['sina' => __('Deneme e-postası gönderilemedi. Sunucu, port, şifreleme, kullanıcı adı ve parolayı denetleyin.')]);
        }

        return $back->with('durum', MailTransport::sendsRealMail()
            ? __('Deneme e-postası :service ile :email adresine gönderildi. Gelen kutunuzu denetleyin.', ['email' => $user->email, 'service' => $transport->service() ?? __('sunucu ayarı')])
            : __('Bu kurulum canlı değil; e-posta hazırlandı ama gönderilmedi.'));
    }
}
