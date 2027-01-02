<?php

namespace App\Settings;

use App\Mail\Services\JsonTransport;
use App\Mail\Services\SesTransport;
use App\Settings\Sections\Mail as MailSection;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Transport\TransportInterface;

/**
 * Panelde seçilen gönderim servisi. Yalnızca canlı ortamda devreye girer: yerelde ve
 * testte .env içindeki "array" postacısı kalır, e-posta gitmez.
 *
 * Seçilen servis uygulamanın varsayılan postacısı olur; form bildirimleri gibi panelin
 * parola sıfırlama iletileri de onunla gider.
 */
class MailTransport
{
    public const MAILER = 'panel';

    public function __construct(private readonly Settings $settings) {}

    public static function sendsRealMail(): bool
    {
        return app()->isProduction();
    }

    /** @return string|null servisin adı; sunucunun ayarı kullanılıyorsa veya servisin bilgisi eksikse null */
    public function service(): ?string
    {
        $account = $this->settings->live('eposta');

        return $account['provider'] === 'sunucu' || ! self::sendsRealMail() || MailSection::missing($account) !== null ? null : MailSection::providers()[$account['provider']];
    }

    /**
     * Canlı sitede ileti gönderecek bir hesap var mı? Paketteki .env, kimsenin dinlemediği 127.0.0.1:587
     * adresiyle gelir; değiştirilmediyse form bildirimi ve parola sıfırlama iletisi gitmez.
     */
    public function ready(): bool
    {
        if (! self::sendsRealMail() || $this->service() !== null) {
            return true;
        }

        $server = config('mail.mailers.smtp');

        return match (config('mail.server_default')) {
            'array', 'log' => false,
            'smtp' => filled($server['url'] ?? null) || filled($server['username']) || (int) $server['port'] === 25
                || ! in_array($server['host'], [null, '', 'localhost', '127.0.0.1'], true),
            default => true,
        };
    }

    /** Ayarlar her uygulandığında çağrılır (Runtime). */
    public function apply(): void
    {
        config([
            // Canlıdan kopyalanan .env gerçek hesabı taşıyabilir; canlı olmayan kurulum yine de göndermez.
            'mail.default' => ! self::sendsRealMail() ? 'array' : ($this->service() === null ? config('mail.server_default') : self::MAILER),
            'mail.mailers.'.self::MAILER => ['transport' => self::MAILER],
        ]);
        Mail::purge(self::MAILER);
        Mail::extend(self::MAILER, $this->transport(...));
    }

    /** Parola ve anahtar yalnızca ilk gönderim anında çözülür. */
    private function transport(): TransportInterface
    {
        $account = $this->settings->live('eposta');

        return match ($account['provider']) {
            'resend', 'unosend' => new JsonTransport($account['provider'], (string) Secrets::reveal($account[$account['provider'].'_key'])),
            'ses' => new SesTransport($account['ses_region'], $account['ses_key_id'], (string) Secrets::reveal($account['ses_secret'])),
            default => Mail::createSymfonyTransport([
                'transport' => 'smtp',
                'scheme' => $account['smtp_encryption'] === 'ssl' ? 'smtps' : 'smtp',
                'host' => $account['smtp_host'],
                'port' => $account['smtp_port'],
                'username' => $account['smtp_username'],
                'password' => Secrets::reveal($account['smtp_password']),
                'require_tls' => $account['smtp_encryption'] === 'tls',
                'timeout' => 10,
            ]),
        };
    }
}
