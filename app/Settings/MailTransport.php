<?php

namespace App\Settings;

use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\Mail;

/**
 * Panelden girilen gönderici ve SMTP hesabı. SMTP yalnızca canlı ortamda devreye
 * girer: yerelde ve testte .env içindeki "array" postacısı kalır, e-posta gitmez.
 */
class MailTransport
{
    private const MAILER = 'panel';

    public function __construct(private readonly Settings $settings) {}

    public static function sendsRealMail(): bool
    {
        return app()->isProduction();
    }

    public function usesPanelAccount(): bool
    {
        return $this->settings->get('eposta.smtp_enabled') && filled($this->settings->get('eposta.smtp_host')) && self::sendsRealMail();
    }

    /** Parola yalnızca gönderim anında çözülür. */
    public function mailer(): Mailer
    {
        if (! $this->usesPanelAccount()) {
            return Mail::mailer();
        }

        $account = $this->settings->live('eposta');
        config(['mail.mailers.'.self::MAILER => [
            'transport' => 'smtp',
            'scheme' => $account['smtp_encryption'] === 'ssl' ? 'smtps' : 'smtp',
            'host' => $account['smtp_host'],
            'port' => $account['smtp_port'],
            'username' => $account['smtp_username'],
            'password' => Secrets::reveal($account['smtp_password']),
            'require_tls' => $account['smtp_encryption'] === 'tls',
            'timeout' => 10,
        ]]);
        Mail::purge(self::MAILER);

        try {
            return Mail::mailer(self::MAILER);
        } finally {
            config(['mail.mailers.'.self::MAILER => null]);
        }
    }
}
