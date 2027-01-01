<?php

namespace App\WordPress;

use App\Webhook\Sender;
use Illuminate\Http\Client\HttpClientException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Eski siteden dosya indirir. Adres, içerikten geldiği için güvenilmez: yalnızca internete açık
 * IP'lere, denetlenen IP'ye bağlanılarak gidilir ve her yönlendirme yeniden denetlenir.
 */
class Fetcher
{
    public const LIMIT = 64 * 1024 * 1024;

    private const HOPS = 4;

    /** @throws ImportFailed */
    public function download(string $url, string $target): void
    {
        for ($hop = 0; $hop < self::HOPS; $hop++) {
            $response = $this->request($url = self::encode($url), $target);

            if (! $response->redirect()) {
                $response->successful() || throw new ImportFailed(__('Eski site dosyayı vermedi (:code).', ['code' => $response->status()]));
                clearstatcache(true, $target);
                // Sınanan istemci gövdeyi dosyaya yazmaz.
                is_file($target) && filesize($target) > 0 || file_put_contents($target, $response->body());

                return;
            }

            $url = self::follow($url, (string) $response->header('Location'));
        }

        throw new ImportFailed(__('Dosyanın adresi çok kez yönlendiriliyor.'));
    }

    private function request(string $url, string $target): Response
    {
        $parts = parse_url($url) ?: [];
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = $parts['host'] ?? '';
        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        if (! in_array($scheme, ['http', 'https'], true) || $host === '' || isset($parts['user']) || ! in_array($port, [80, 443], true)) {
            throw new ImportFailed(__('Dosyanın adresi geçersiz.'));
        }

        $addresses = $this->addresses($host);
        $addresses === [] && throw new Unreachable(__('Dosyanın alan adı bulunamadı.'));
        array_all($addresses, Sender::isPublic(...)) || throw new ImportFailed(__('Dosyanın adresi iç ağa çıkıyor; indirilmedi.'));

        try {
            return Http::connectTimeout(5)->timeout(30)->withoutRedirecting()->withUserAgent('Mozilla/5.0 (compatible; site-aktarimi)')
                ->withOptions([
                    'sink' => $target,
                    'progress' => fn ($total, $received) => max($total, $received) > self::LIMIT ? throw new ImportFailed(self::tooLarge()) : null,
                    'curl' => [CURLOPT_RESOLVE => ["$host:$port:".implode(',', array_map(fn (string $ip) => str_contains($ip, ':') ? "[$ip]" : $ip, $addresses))]],
                ])->get($url);
        } catch (HttpClientException) {
            throw new Unreachable(__('Eski siteye bağlanılamadı veya dosya 30 saniyede inmedi.'));
        }
    }

    public static function tooLarge(): string
    {
        return __('Dosya :size MB sınırını aşıyor.', ['size' => (string) (self::LIMIT / 1024 / 1024)]);
    }

    /** WordPress Türkçe harfli alan adını ve dosya adını adreste olduğu gibi bırakabilir. */
    private static function encode(string $url): string
    {
        $url = str_starts_with($url, '//') ? 'https:'.$url : trim($url);
        $url = (string) preg_replace_callback('#^(https?://)([^/?\#:@]*[^\x00-\x7F][^/?\#:@]*)#i', fn (array $match) => $match[1].(function_exists('idn_to_ascii') ? idn_to_ascii($match[2]) : ''), $url);

        return (string) preg_replace_callback('/[^\x21-\x7E]/', fn (array $byte) => rawurlencode($byte[0]), $url);
    }

    private static function follow(string $from, string $location): string
    {
        if (preg_match('#^(https?:)?//#i', $location)) {
            return $location;
        }

        $base = parse_url($from);

        return $base['scheme'].'://'.$base['host'].'/'.ltrim($location, '/');
    }

    /** @return list<string> */
    protected function addresses(string $host): array
    {
        $host = trim($host, '[]');

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [$host];
        }

        $records = @dns_get_record($host, DNS_A | DNS_AAAA) ?: [];

        return array_values(array_filter(array_map(fn (array $record) => $record['ip'] ?? $record['ipv6'] ?? null, $records)));
    }
}
