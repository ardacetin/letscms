<?php

namespace App\Panel;

use A17\Twill\Notifications\PasswordResetByAdmin;
use A17\Twill\Notifications\Reset;
use A17\Twill\Notifications\TemporaryPassword;
use A17\Twill\Notifications\Welcome;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

/**
 * Yönetici kullanıcı eklerken veya parola verirken e-posta gitmezse kayıt geri alınmaz;
 * yönetici uyarıyı panelde görür. E-posta servisi bağlanmadan da kullanıcı açılabilsin diye.
 * "Parolamı unuttum" iletisi gitmezse kullanıcı hata ekranı yerine ne yapacağını görür.
 */
class NoticeChannel extends MailChannel
{
    public function send($notifiable, Notification $notification)
    {
        try {
            return parent::send($notifiable, $notification);
        } catch (TransportExceptionInterface $e) {
            $warning = match (true) {
                $notification instanceof Welcome => __('Davet e-postası gönderilemedi. "E-posta gönderimi" bölümünü denetleyin veya "Register account now" ile kullanıcıya parola verin.'),
                $notification instanceof PasswordResetByAdmin, $notification instanceof TemporaryPassword => __('Parola kaydedildi ama bildirim e-postası gönderilemedi. Parolayı kullanıcıya siz iletin.'),
                $notification instanceof Reset => __('Parola sıfırlama e-postası gönderilemedi; sitenin e-posta hesabı tanımlı değil veya çalışmıyor. Başka bir yönetici size Kullanıcılar ekranından yeni parola verebilir.'),
                default => throw $e,
            };

            // Servisin yanıtı alıcının adresini taşıyabilir; yalnızca türü yazılır.
            Log::warning('Panel kullanıcısına e-posta gönderilemedi.', ['tur' => $e::class]);

            if ($notification instanceof Reset) {
                throw new HttpResponseException(back()->withErrors(['email' => $warning]));
            }

            // "Daveti yeniden gönder" bağlantısı, gönderilmeyen iletiye "gönderildi" demesin.
            if (request()->isMethod('GET')) {
                throw new HttpResponseException(back()->with('status', $warning));
            }

            session()->flash('status', $warning);

            return null;
        }
    }
}
