<?php

namespace App\Assistant;

use RuntimeException;

/** İstek sonuç vermedi. Servisin yanıtı kullanıcının metnini taşıyabildiği için yalnızca nedeni tutulur. */
class AssistantException extends RuntimeException
{
    public const CONNECTION = 'baglanti';

    public const KEY = 'anahtar';

    public const QUOTA = 'kota';

    public const REQUEST = 'istek';

    public const BUSY = 'mesgul';

    public const REFUSED = 'ret';

    public const TOO_LONG = 'uzun';

    public const UNREADABLE = 'okunamadi';

    public const LIMIT = 'sinir';

    public const IMAGE = 'gorsel';

    public function __construct(public readonly string $reason, public readonly string $service = '', public readonly ?int $status = null)
    {
        parent::__construct(trim("$service: $reason ".($status ?? '')));
    }

    public static function fromStatus(string $service, int $status): self
    {
        return new self(match (true) {
            in_array($status, [401, 403], true) => self::KEY,
            in_array($status, [402, 429], true) => self::QUOTA,
            $status >= 500 => self::BUSY,
            default => self::REQUEST,
        }, $service, $status);
    }

    /** Servis metin üretmeden döndüyse istek sahibinin aylık hakkından düşmez. */
    public function free(): bool
    {
        return in_array($this->reason, [self::CONNECTION, self::KEY, self::QUOTA, self::REQUEST, self::BUSY], true);
    }

    /** Panelde görünen, ne yapılacağını söyleyen ileti. */
    public function advice(): string
    {
        $values = ['service' => $this->service, 'status' => (string) $this->status];

        return match ($this->reason) {
            self::CONNECTION => __(':service adresine ulaşılamadı veya yanıt çok gecikti. Biraz sonra yeniden deneyin.', $values),
            self::KEY => __(':service anahtarı kabul etmedi (yanıt kodu :status). Yönetici, Entegrasyonlar > Yapay zekâ bölümünden anahtarı denetlemeli.', $values),
            self::QUOTA => __(':service hesabının bakiyesi veya istek sınırı doldu (yanıt kodu :status). Hesabı :service panelinden denetleyin.', $values),
            self::REQUEST => __(':service isteği kabul etmedi (yanıt kodu :status). Yönetici, Entegrasyonlar > Yapay zekâ bölümündeki model adını denetlemeli.', $values),
            self::BUSY => __(':service şu anda yanıt veremiyor (yanıt kodu :status). Biraz sonra yeniden deneyin.', $values),
            self::REFUSED => __(':service bu metin için yanıt vermeyi reddetti. İsteği değiştirip yeniden deneyin.', $values),
            self::TOO_LONG => __('Metin tek seferde işlenemeyecek kadar uzun. Daha kısa bir bölümle deneyin.'),
            self::LIMIT => __('Sitenin bu ayki yapay zekâ istek sınırı doldu. Yönetici sınırı Entegrasyonlar > Yapay zekâ bölümünden yükseltebilir.'),
            self::IMAGE => __('Görsel okunamadı. Dosyayı JPG veya PNG olarak yeniden yükleyip deneyin.'),
            default => __(':service okunabilir bir sonuç döndürmedi. Yeniden deneyin.', $values),
        };
    }
}
