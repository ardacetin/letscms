<?php

namespace App\Http\Controllers\Twill;

use App\Mail\Services\MailServiceException;
use App\Settings\ConsentServices;
use App\Settings\MailTransport;
use App\Settings\Settings;
use Illuminate\Http\Client\ConnectionException;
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
        abort_unless(isset(ConsentServices::LABELS[$service]), 404);

        $content = $this->settings->draft('entegrasyonlar') ?? $this->settings->live('entegrasyonlar');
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
        } catch (ConnectionException) {
            return $back->withErrors(['sina' => __(':label sunucusuna ulaşılamadı. Sunucunun dış bağlantı izinlerini denetleyin.', ['label' => $label])]);
        }

        return $response->successful()
            ? $back->with('durum', __(':label yanıt verdi. Verinin doğru hesaba düştüğünü sağlayıcının kendi panelinden doğrulayın.', ['label' => $label]))
            : $back->withErrors(['sina' => __(':label bu kimliği kabul etmedi (yanıt kodu :status). Kimliği denetleyin.', ['label' => $label, 'status' => $response->status()])]);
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
