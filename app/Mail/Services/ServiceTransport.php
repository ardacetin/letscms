<?php

namespace App\Mail\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

/** SMTP yerine servisin web adresine (HTTPS) gönderim. SMTP kapısı kapalı sunucularda da çalışır. */
abstract class ServiceTransport extends AbstractTransport
{
    abstract protected function name(): string;

    abstract protected function request(PendingRequest $http, SentMessage $message): Response;

    protected function doSend(SentMessage $message): void
    {
        try {
            $response = $this->request(Http::timeout(15)->connectTimeout(5)->withoutRedirecting()->acceptJson(), $message);
        } catch (ConnectionException) {
            throw new MailServiceException($this->name());
        }

        if (! $response->successful()) {
            throw new MailServiceException($this->name(), $response->status());
        }
    }

    public function __toString(): string
    {
        return $this->name();
    }
}
