<?php

namespace App\Support;

use App\Models\MissingPage;
use App\Settings\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Throwable;

/** Bulunamayan adreslerin sayısı. Kapalıyken yazmaz; ziyaretçiyi tanıtan hiçbir şey saklamaz. */
class MissingPages
{
    /** Liste bundan uzun olmaz; otomatik taramalar veritabanını büyütemez. */
    public const LIMIT = 1000;

    public const DAYS = 90;

    /** Açık arayan taramalar: bu sitede hiç var olmamış adresler listeyi doldurmasın. */
    private const NOISE = '~(^|/)(\.|wp-(admin|includes|login|json|config)|xmlrpc|cgi-bin|phpmyadmin|vendor/)|\.(php\d?|aspx?|jsp|cgi|env|sql|bak|old|ini|ya?ml|log|sh|git\w*)(/|$)~i';

    public function __construct(private readonly Settings $settings) {}

    /** Ziyaretçi beklemesin diye yanıt gönderildikten sonra yazılır. */
    public function remember(Request $request, string $path): void
    {
        if (! $this->settings->live('seo')['missing_pages'] || ! $request->isMethod('GET') || mb_strlen($path) > 500 || preg_match(self::NOISE, $path)) {
            return;
        }

        $from = $this->source($request);
        $key = '404|'.sha1($request->ip().config('app.key'));
        defer(fn () => RateLimiter::attempt($key, 30, fn () => $this->write($path, $from)))->always();
    }

    private function write(string $path, ?string $from): void
    {
        try {
            $seen = ['last_seen_at' => now()] + ($from === null ? [] : ['referrer' => $from]);

            if (MissingPage::query()->where('path', $path)->update($seen + ['hits' => DB::raw('hits + 1')]) > 0) {
                return;
            }

            MissingPage::query()->where('last_seen_at', '<', now()->subDays(self::DAYS))->delete();

            if (MissingPage::query()->count() >= self::LIMIT) {
                MissingPage::query()->orderBy('hits')->orderBy('last_seen_at')->limit(1)->delete();
            }

            MissingPage::query()->insertOrIgnore(['path' => $path, 'referrer' => $from, 'hits' => 1, 'first_seen_at' => now(), 'last_seen_at' => now()]);
        } catch (Throwable $problem) {
            // Sayaç yazılamadı diye ziyaretçinin gördüğü sayfa değişmez.
            report($problem);
        }
    }

    /** Bağlantının bulunduğu yer: bu sitede sayfanın yolu, dışarıda yalnızca alan adı. */
    private function source(Request $request): ?string
    {
        $referrer = parse_url((string) $request->headers->get('referer')) ?: [];
        $host = strtolower((string) ($referrer['host'] ?? ''));

        if ($host === '' || ! preg_match('/^[a-z0-9.\-]+$/', $host)) {
            return null;
        }

        return Str::limit($host === strtolower($request->getHost()) ? SitePath::normalize($referrer['path'] ?? '/') ?? '/' : $host, 250, '');
    }
}
