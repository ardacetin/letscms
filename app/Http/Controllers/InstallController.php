<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureInstalled;
use App\Install\AdminAccount;
use App\Install\EnvFile;
use App\Install\Installation;
use App\Install\Requirements;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

/** Tarayıcıdan ilk kurulum ve dosyaları elle yüklenen sürümün tamamlanması. */
class InstallController
{
    private const ATTEMPTS = 5;

    public function __construct(private readonly Requirements $requirements, private readonly Installation $installation) {}

    public function __invoke(Request $request): Response
    {
        $problems = $this->requirements->problems($request);

        if ($problems !== []) {
            return $this->page('kurulum.eksikler', ['problems' => $problems], 503);
        }

        if (! $request->isMethod('POST')) {
            return $this->form();
        }

        // Aynı anda gönderilen iki istek tabloları iki kez kurmasın.
        $lock = fopen(storage_path('framework/kurulum.lock'), 'c');

        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return $this->form(__('Kurulum şu anda başka bir pencerede sürüyor. Bitmesini bekleyip sayfayı yenileyin.'), 409);
        }

        try {
            return $this->installation->ready() ? $this->done() : $this->install($request);
        } catch (ValidationException $exception) {
            return $this->form(status: 422, errors: $exception->errors(), old: $request->only('site_name', 'name', 'email'));
        } catch (Throwable $exception) {
            // İleti sorgu değerlerini taşıyabilir; yalnızca türü ve kodu yazılır.
            Log::error('Kurulum tamamlanamadı.', ['tür' => $exception::class, 'kod' => $exception->getCode()]);

            return $this->form(
                __('Kurulum yarıda kaldı (kod: :exception). Yeniden deneyebilirsiniz; tamamlanan adımlar atlanır. Sorun sürerse storage/logs dizinindeki günlüğe bakın.', ['exception' => $exception->getCode() ?: class_basename($exception)]),
                500,
                old: $request->only('site_name', 'name', 'email'),
            );
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function install(Request $request): Response
    {
        $update = $this->installation->hasAdmin();
        $named = $this->installation->hasSettings();

        $this->verifyOwner($request);

        $data = $update ? [] : Validator::make($this->input($request), [
            'site_name' => $named ? ['nullable'] : ['required', 'string', 'max:120'],
            ...collect(AdminAccount::rules())->except('email')->all(),
            // Tablolar henüz olmayabilir; ilk hesapta teklik aranmaz.
            'email' => ['required', 'email', 'max:190'],
        ], [], __('kurulum.fields'))->validate();

        // Kimi hosting bu işlevi kapatır; kapalı işlevi çağırmak PHP 8'de hatadır.
        function_exists('set_time_limit') && @set_time_limit(300);

        if (! $update) {
            $this->useInstallDefaults($request, $data, $named);
        }

        $this->refreshFiles();
        $this->installation->running = true;

        if (Artisan::call('migrate', ['--force' => true]) !== 0) {
            throw new \RuntimeException('migrate');
        }

        if (! $update) {
            AdminAccount::create($data['name'], $data['email'], $data['password']);
        }

        $this->installation->markReady();

        return $this->done($update);
    }

    /** Sayfayı ilk açan değil, sunucudaki .env dosyasını bilen kişi kurabilir. */
    private function verifyOwner(Request $request): void
    {
        $key = 'kurulum:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::ATTEMPTS)) {
            throw ValidationException::withMessages(['database_password' => __('kurulum.limited', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)])]);
        }

        $given = $request->input('database_password');

        if (! hash_equals((string) config('database.connections.mysql.password'), is_string($given) ? $given : '')) {
            RateLimiter::hit($key, 600);

            throw ValidationException::withMessages(['database_password' => __('kurulum.mismatch')]);
        }
    }

    /** @return array<string, mixed> */
    private function input(Request $request): array
    {
        $trim = fn (string $key) => is_string($value = $request->input($key)) ? trim($value) : null;

        return [
            'site_name' => $trim('site_name'),
            'name' => $trim('name'),
            'email' => mb_strtolower((string) $trim('email')),
            'password' => $request->input('password'),
            'password_confirmation' => $request->input('password_confirmation'),
        ];
    }

    /** @param array<string, mixed> $data */
    private function useInstallDefaults(Request $request, array $data, bool $named): void
    {
        if (! $named) {
            config([
                'site.name' => $data['site_name'],
                'site.contact.recipient' => config('site.contact.recipient') ?: $data['email'],
            ]);
        }

        // Şablondaki örnek adres duruyorsa sitenin açıldığı adres yazılır.
        if (! app()->isLocal() && in_array(parse_url((string) config('app.url'), PHP_URL_HOST), [null, 'localhost', '127.0.0.1'], true)) {
            $url = $request->getSchemeAndHttpHost();
            config(['app.url' => $url, 'app.server_url' => $url]);
            EnvFile::write(['APP_URL' => $url]);
        }
    }

    /** Dosyalar elle yüklendiyse eski sürümün derlenmiş görünümleri kalmış olabilir. */
    private function refreshFiles(): void
    {
        if (is_dir(base_path('public'))) {
            return;
        }

        // Dosya yöneticisinden kopyalanan .env herkese okunur olabilir; "site init" de 600 yapar.
        @chmod(app()->environmentFilePath(), 0600);
        File::ensureDirectoryExists(public_path('storage'));
        $this->installation->forgetCompiledViews();
    }

    /**
     * @param  array<string, list<string>>  $errors
     * @param  array<string, mixed>  $old
     */
    private function form(?string $message = null, int $status = 200, array $errors = [], array $old = []): Response
    {
        return $this->page('kurulum.form', [
            'update' => $this->installation->hasAdmin(),
            'named' => $this->installation->hasSettings(),
            'action' => url(EnsureInstalled::PATH),
            'message' => $message,
            'failed' => array_map(fn (array $messages) => $messages[0], $errors),
            'old' => array_filter($old, 'is_string'),
        ], $status);
    }

    private function done(bool $update = false): Response
    {
        return $this->page('kurulum.tamam', ['update' => $update, 'panel' => url(config('twill.admin_app_path'))]);
    }

    /** @param array<string, mixed> $data */
    private function page(string $view, array $data, int $status = 200): Response
    {
        return response()->view($view, $data, $status, ['Cache-Control' => 'no-store', 'X-Robots-Tag' => 'noindex', 'X-Frame-Options' => 'DENY', 'Referrer-Policy' => 'same-origin']);
    }
}
