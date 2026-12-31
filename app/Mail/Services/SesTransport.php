<?php

namespace App\Mail\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;

/**
 * Amazon SES v2. Tek bir istek için AWS'nin on binlerce dosyalık paketini kurmamak adına
 * "Signature Version 4" imzası burada hesaplanır.
 */
class SesTransport extends ServiceTransport
{
    private const PATH = '/v2/email/outbound-emails';

    public function __construct(
        private readonly string $region,
        private readonly string $keyId,
        #[\SensitiveParameter] private readonly string $secret,
    ) {
        parent::__construct();
    }

    protected function name(): string
    {
        return 'Amazon SES';
    }

    protected function request(PendingRequest $http, SentMessage $message): Response
    {
        $host = "email.$this->region.amazonaws.com";
        $body = json_encode([
            'FromEmailAddress' => $message->getEnvelope()->getSender()->getEncodedAddress(),
            'Destination' => ['ToAddresses' => array_map(fn (Address $address) => $address->getEncodedAddress(), $message->getEnvelope()->getRecipients())],
            'Content' => ['Raw' => ['Data' => base64_encode($message->toString())]],
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $time = gmdate('Ymd\THis\Z');

        return $http->withHeaders(['X-Amz-Date' => $time, 'Authorization' => self::authorization($this->region, $this->keyId, $this->secret, $host, self::PATH, $body, $time)])
            ->withBody($body, 'application/json')->post("https://$host".self::PATH);
    }

    /** @param string $time YYYYAAGGTSSDDSSZ, evrensel saat */
    public static function authorization(string $region, string $keyId, #[\SensitiveParameter] string $secret, string $host, string $path, string $body, string $time): string
    {
        $scope = substr($time, 0, 8)."/$region/ses/aws4_request";
        $signed = 'content-type;host;x-amz-date';
        $request = "POST\n$path\n\ncontent-type:application/json\nhost:$host\nx-amz-date:$time\n\n$signed\n".hash('sha256', $body);
        $key = array_reduce(explode('/', $scope), fn (string $key, string $part) => hash_hmac('sha256', $part, $key, true), 'AWS4'.$secret);
        $signature = hash_hmac('sha256', "AWS4-HMAC-SHA256\n$time\n$scope\n".hash('sha256', $request), $key);

        return "AWS4-HMAC-SHA256 Credential=$keyId/$scope, SignedHeaders=$signed, Signature=$signature";
    }
}
