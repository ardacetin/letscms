<?php

namespace App\Webhook;

use App\Settings\Secrets;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Tek bir bildirimi gönderir. İmza "Standard Webhooks" biçimindedir. Adres yalnızca
 * internete açık IP'lere çözülüyorsa ve denetlenen IP'ye bağlanılarak kullanılır; böylece
 * sunucunun iç ağına veya bulut sağlayıcının kimlik adresine istek gönderilemez.
 */
class Sender
{
    /** Canlı olmayan kurulum gerçek bildirim göndermez. */
    public static function sendsReal(): bool
    {
        return app()->isProduction();
    }

    /** @return array{int|null, string|null} yanıt kodu ve hata; başarılıysa hata yoktur */
    public function send(string $url, ?int $secret, string $id, array $payload): array
    {
        $key = Secrets::reveal($secret);

        if ($key === null) {
            return [null, 'İmza anahtarı okunamadı; panelde yeniden yazın.'];
        }

        $host = (string) parse_url($url, PHP_URL_HOST);
        $addresses = $this->addresses($host);

        if ($addresses === []) {
            return [null, 'Alan adı bulunamadı.'];
        }

        if (array_filter($addresses, fn (string $ip) => ! self::isPublic($ip)) !== []) {
            return [null, 'Adres iç ağa çıkıyor; gönderilmedi.'];
        }

        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $time = time();

        try {
            $response = Http::timeout(5)->connectTimeout(3)->withoutRedirecting()
                ->withOptions(['curl' => [CURLOPT_RESOLVE => ["$host:443:".implode(',', array_map(fn (string $ip) => str_contains($ip, ':') ? "[$ip]" : $ip, $addresses))]]])
                ->withHeaders(['webhook-id' => $id, 'webhook-timestamp' => (string) $time, 'webhook-signature' => self::signature($key, $id, $time, $body)])
                ->withBody($body, 'application/json')->post($url);
        } catch (ConnectionException) {
            return [null, 'Bağlantı kurulamadı veya 5 saniyede yanıt gelmedi.'];
        }

        return [$response->status(), $response->successful() ? null : 'Alıcı bildirimi kabul etmedi.'];
    }

    public static function signature(string $key, string $id, int $time, string $body): string
    {
        return 'v1,'.base64_encode(hash_hmac('sha256', "$id.$time.$body", (string) base64_decode(substr($key, 6)), true));
    }

    public static function isPublic(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE) !== false
            // Çok noktaya yayın ve IPv6 içine gömülü IPv4 adresleri.
            && ! preg_match('/^(22[4-9]|23\d)\.|^ff|^64:ff9b:/i', $ip);
    }

    /** @return list<string> */
    protected function addresses(string $host): array
    {
        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(fn (array $record) => $record['ip'] ?? $record['ipv6'] ?? null, $records)));
    }
}
