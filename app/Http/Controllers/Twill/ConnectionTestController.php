<?php

namespace App\Http\Controllers\Twill;

use App\Settings\ConsentServices;
use App\Settings\MailTransport;
use App\Settings\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Http;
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
            return $back->withErrors(['sina' => 'Meta Pixel kimliği buradan doğrulanamaz: Meta, geçersiz kimliğe de aynı dosyayı verir. Yayımladıktan sonra Meta Etkinlik Yöneticisi’nden bakın.']);
        }

        if ($id === '' && $service !== 'youtube') {
            return $back->withErrors(['sina' => "$label için önce kimliği yazıp taslağı kaydedin."]);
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
            return $back->withErrors(['sina' => "$label sunucusuna ulaşılamadı. Sunucunun dış bağlantı izinlerini denetleyin."]);
        }

        return $response->successful()
            ? $back->with('durum', "$label yanıt verdi".($id === '' ? '.' : " ve kimliği tanıdı: $label.").' Verinin doğru hesaba düştüğünü sağlayıcının kendi panelinden doğrulayın.')
            : $back->withErrors(['sina' => "$label bu kimliği kabul etmedi (yanıt kodu {$response->status()}). Kimliği denetleyin."]);
    }

    public function mail(Request $request, MailTransport $transport): RedirectResponse
    {
        $user = $request->user('twill_users');
        $back = redirect()->route('twill.ayar.yayin', 'eposta');

        try {
            $transport->mailer()->raw('Bu ileti, panelden istenen gönderim denemesidir.', fn (Message $message) => $message
                ->to($user->email)->subject($this->settings->live('genel')['name'].': deneme e-postası'));
        } catch (Throwable $exception) {
            // Hata metni sunucu adresi ve kullanıcı adı taşıyabilir; ekrana ve kayda türü yazılır.
            report(new \RuntimeException('Deneme e-postası gönderilemedi: '.$exception::class));

            return $back->withErrors(['sina' => 'Deneme e-postası gönderilemedi. Sunucu, port, şifreleme, kullanıcı adı ve parolayı denetleyin.']);
        }

        return $back->with('durum', MailTransport::sendsRealMail()
            ? "Deneme e-postası $user->email adresine gönderildi. Gelen kutunuzu denetleyin."
            : 'Bu kurulum canlı değil; e-posta hazırlandı ama gönderilmedi.');
    }
}
