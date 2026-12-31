<?php

namespace App\Mail\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\MessageConverter;
use Symfony\Component\Mime\Part\DataPart;

/** Resend ve Unosend aynı JSON gövdesini kabul eder. */
class JsonTransport extends ServiceTransport
{
    private const SERVICES = [
        'resend' => ['name' => 'Resend', 'url' => 'https://api.resend.com/emails', 'extra' => []],
        // Unosend izlemeyi kendiliğinden açar: iletiye gizli görsel koyar, bağlantıları değiştirir.
        'unosend' => ['name' => 'Unosend', 'url' => 'https://api.unosend.co/emails', 'extra' => ['tracking' => ['open' => false, 'click' => false], 'priority' => 'high']],
    ];

    public function __construct(private readonly string $service, #[\SensitiveParameter] private readonly string $key)
    {
        parent::__construct();
    }

    protected function name(): string
    {
        return self::SERVICES[$this->service]['name'];
    }

    protected function request(PendingRequest $http, SentMessage $message): Response
    {
        $email = MessageConverter::toEmail($message->getOriginalMessage());
        $envelope = $message->getEnvelope();
        $list = fn (array $addresses) => array_map(fn (Address $address) => $address->toString(), $addresses);
        $visible = array_map(fn (Address $address) => $address->getAddress(), [...$email->getTo(), ...$email->getCc()]);
        $hidden = array_filter($envelope->getRecipients(), fn (Address $address) => ! in_array($address->getAddress(), $visible, true));

        return $http->withToken($this->key)->post(self::SERVICES[$this->service]['url'], array_filter([
            'from' => ($email->getFrom()[0] ?? $envelope->getSender())->toString(),
            'to' => $list($email->getTo()),
            'cc' => $list($email->getCc()),
            'bcc' => $list(array_values($hidden)),
            'reply_to' => isset($email->getReplyTo()[0]) ? $email->getReplyTo()[0]->toString() : null,
            'subject' => $email->getSubject(),
            'text' => $email->getTextBody(),
            'html' => $email->getHtmlBody(),
            'attachments' => array_map(fn (DataPart $part) => [
                'filename' => $part->getFilename() ?? 'ek',
                'content' => base64_encode($part->getBody()),
                'content_type' => $part->getContentType(),
            ], $email->getAttachments()),
        ], fn (mixed $value) => $value !== null && $value !== []) + self::SERVICES[$this->service]['extra']);
    }
}
