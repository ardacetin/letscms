<?php

namespace App\Install;

use App\Site\Release;
use App\Site\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PDOException;
use Throwable;

/** Kurulumdan önceki denetim. Yalnızca düzeltilmesi gerekenleri, nasıl düzeltileceğiyle döndürür. */
class Requirements
{
    private const EXTENSIONS = ['ctype', 'curl', 'dom', 'exif', 'fileinfo', 'iconv', 'mbstring', 'openssl', 'pdo_mysql', 'session', 'simplexml', 'tokenizer'];

    public function __construct(private readonly Site $site, private readonly Installation $installation) {}

    /** @return list<string> */
    public function problems(Request $request): array
    {
        return array_values(array_filter([
            ...$this->server(),
            ...$this->connection($request),
            $this->database(),
        ]));
    }

    /** @return list<string|null> */
    private function server(): array
    {
        $missing = array_filter(self::EXTENSIONS, fn (string $name) => ! extension_loaded($name));
        $locked = array_filter(['storage/app', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'bootstrap/cache'],
            fn (string $directory) => ! is_writable(base_path($directory)));
        $image = extension_loaded('imagick') || (extension_loaded('gd') && function_exists('imagewebp') && function_exists('imagejpeg'));
        $manifest = Release::manifest();

        return [
            $missing === [] ? null : __('Hosting panelinden şu PHP eklentilerini açın: :missing.', ['missing' => implode(', ', $missing)]),
            $image ? null : __('Görselleri işlemek için PHP\'nin gd (WebP ve JPEG destekli) veya imagick eklentisini açın.'),
            $locked === [] ? null : __('PHP şu dizinlere yazamıyor: :locked. Dizinlerin sahibi hosting kullanıcısı, izinleri 755 olmalıdır.', ['locked' => implode(', ', $locked)]),
            WebRules::sync() ? null : __('Web kökündeki .htaccess dosyasına yazılamıyor. Dosyanın ve dizinin sahibi hosting kullanıcısı olmalıdır.'),
            is_file(public_path('assets/twill/twill-manifest.json')) ? null : __('Panel dosyaları eksik. Paketi yeniden yükleyin.'),
            (Release::build()['site'] ?? null) === $this->site->key() && ($manifest === null || ($manifest['site'] ?? null) === $this->site->key())
                ? null : __('Yüklenen paket bu SITE_KEY değeri için üretilmemiş. Doğru paketi yükleyin veya .env içindeki SITE_KEY değerini düzeltin.'),
        ];
    }

    /** @return list<string|null> */
    private function connection(Request $request): array
    {
        $open = app()->isLocal() || app()->runningUnitTests();

        return [
            $open || $request->isSecure() ? null
                : __('Bu sayfayı https:// ile açın. Adres açılmıyorsa hosting panelinden SSL sertifikasını etkinleştirin.'),
            $open || blank(config('database.connections.mysql.database')) || filled(config('database.connections.mysql.password')) ? null
                : __('Veritabanı kullanıcısının parolası boş. Hosting panelinden parola verin ve .env içindeki DB_PASSWORD alanına yazın.'),
        ];
    }

    private function database(): ?string
    {
        if (blank(config('database.connections.mysql.database')) || blank(config('database.connections.mysql.username'))) {
            return __('.env içinde DB_DATABASE, DB_USERNAME ve DB_PASSWORD alanlarını doldurun.');
        }

        try {
            DB::connection()->getPdo();

            return $this->installation->databaseIsForeign()
                ? __('Veritabanında başka bir uygulamanın tabloları var. Bu site için boş bir veritabanı açın.')
                : null;
        } catch (Throwable $exception) {
            $error = $exception instanceof PDOException ? $exception : $exception->getPrevious();

            return match ((int) ($error?->errorInfo[1] ?? $error?->getCode())) {
                1045 => __('Veritabanı kullanıcı adı veya parolası yanlış. .env içindeki DB_USERNAME ve DB_PASSWORD alanlarını kontrol edin.'),
                1044 => __('Veritabanı kullanıcısının bu veritabanında yetkisi yok. Hosting panelinden bütün yetkileri verin.'),
                1049 => __('.env içindeki DB_DATABASE adında bir veritabanı yok.'),
                default => __('Veritabanı sunucusuna ulaşılamadı. .env içindeki DB_HOST ve DB_PORT alanlarını kontrol edin.'),
            };
        }
    }
}
