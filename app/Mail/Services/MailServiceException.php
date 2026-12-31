<?php

namespace App\Mail\Services;

use Symfony\Component\Mailer\Exception\TransportException;

/** Servis iletiyi kabul etmedi. Servisin yanıtı alıcı adresi taşıyabildiği için yalnızca kodu tutulur. */
class MailServiceException extends TransportException
{
    public function __construct(public readonly string $service, public readonly ?int $status = null)
    {
        parent::__construct("$service: ".($status === null ? 'bağlantı kurulamadı' : "yanıt $status"));
    }
}
