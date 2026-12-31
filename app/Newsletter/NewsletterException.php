<?php

namespace App\Newsletter;

use RuntimeException;

/** Servis isteği kabul etmedi. Yanıtın kendisi e-posta adresi taşıyabildiği için yalnızca kodu tutulur. */
class NewsletterException extends RuntimeException
{
    public function __construct(public readonly string $service, public readonly ?int $status = null)
    {
        parent::__construct("$service: ".($status === null ? 'bağlantı kurulamadı' : "yanıt $status"));
    }
}
