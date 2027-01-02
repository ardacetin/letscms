<?php

namespace App\Console\Commands;

use A17\Twill\Models\User;
use App\Design\SiteDesign;
use App\Models\Form;
use App\Settings\MailTransport;
use App\Site\Release;
use App\Site\Site;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Dağıtımdan önce ve sonra çalışır; hata varsa sıfırdan farklı kodla çıkar. */
class CheckSite extends Command
{
    protected $signature = 'site:check
        {--key-only : Yalnızca SITE_KEY, paket ve derleme eşleşmesini denetler}';

    protected $description = 'Kurulumun site anahtarını ve çalışma koşullarını denetler';

    private bool $failed = false;

    public function handle(Site $site): int
    {
        if (! $site->isValid()) {
            $this->report(false, 'Site anahtarı', $site->error());

            return self::FAILURE;
        }

        $this->report(true, 'Site anahtarı', $site->key());

        $problems = app(SiteDesign::class)->errors();
        $this->report($problems === [], 'Tema ayarları', $problems === [] ? 'geçerli' : implode(' ', $problems));

        $release = Release::manifest();
        $this->report(
            $release === null || ($release['site'] ?? null) === $site->key(),
            'Sürüm',
            $release === null
                ? 'geliştirme kopyası (release.json yok)'
                : ($release['version'] ?? '?').' / paket sitesi: '.($release['site'] ?? '?'),
        );

        $build = Release::build();
        $this->report(
            ($build['site'] ?? null) === $site->key(),
            'Ön yüz derlemesi',
            $build === null ? 'public/build/site.json yok; npm run build çalıştırın' : 'derlenen site: '.($build['site'] ?? '?'),
        );

        if (! $this->option('key-only')) {
            $this->checkRuntime();
        }

        return $this->failed ? self::FAILURE : self::SUCCESS;
    }

    private function checkRuntime(): void
    {
        $this->report(filled(config('app.key')), 'APP_KEY', filled(config('app.key')) ? 'tanımlı' : 'boş');
        $this->report(
            ! app()->isProduction() || ! config('app.debug'),
            'Hata ayıklama',
            config('app.debug') ? 'açık (canlıda kapalı olmalı)' : 'kapalı',
        );

        foreach (['storage', 'bootstrap/cache'] as $directory) {
            $this->report(is_writable(base_path($directory)), $directory, is_writable(base_path($directory)) ? 'yazılabilir' : 'yazılamıyor');
        }

        $this->report(is_file(public_path('assets/twill/twill-manifest.json')), 'Panel dosyaları', is_file(public_path('assets/twill/twill-manifest.json'))
            ? 'hazır' : 'eksik; composer twill-assets çalıştırın');

        $image = extension_loaded('imagick') || extension_loaded('gd');
        $this->report($image, 'Görsel işleme', $image ? 'hazır' : 'GD veya Imagick eklentisi gerekli');

        try {
            $version = (string) DB::selectOne('select version() as version')->version;
            $this->report(true, 'Veritabanı', DB::getDatabaseName().' ('.$version.')');
        } catch (Throwable $exception) {
            $this->report(false, 'Veritabanı', 'bağlanılamadı ('.$exception::class.')');

            return;
        }

        $pending = $this->pendingMigrations();
        $this->report($pending === 0, 'Şema', $pending === 0 ? 'güncel' : $pending.' bekleyen migration');

        if ($pending === 0) {
            $admins = User::query()->where('role', 'SUPERADMIN')->where('published', true)->count();
            $this->note($admins > 0, 'Yönetici', $admins > 0 ? $admins.' süper yönetici' : 'yok; php artisan site:admin çalıştırın');
        }

        if ($pending === 0) {
            $empty = Form::query()->where('published', true)->get()->filter(fn (Form $form) => $form->recipientList() === []);
            $this->note($empty->isEmpty(), 'Form alıcısı', $empty->isEmpty() ? 'tanımlı' : 'panelde boş: '.$empty->pluck('title')->implode(', '));
        }

        $transport = app(MailTransport::class);
        $mailer = ($service = $transport->service()) ? "panelden seçilen $service" : config('mail.default');
        $this->note($transport->ready(), 'E-posta', $transport->ready() ? $mailer : 'gönderim hesabı tanımlı değil; panelde "E-posta gönderimi" bölümünden tanımlayın');
        $this->note(! app()->isProduction() || config('session.secure'), 'Güvenli çerez', config('session.secure') ? 'açık' : 'SESSION_SECURE_COOKIE=false');
    }

    private function pendingMigrations(): int
    {
        $migrator = app('migrator');
        $files = $migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')]));
        $ran = Schema::hasTable('migrations') ? $migrator->getRepository()->getRan() : [];

        return count(array_diff(array_keys($files), $ran));
    }

    private function report(bool $ok, string $label, string $detail): void
    {
        $this->failed = $this->failed || ! $ok;
        $this->components->twoColumnDetail($label, ($ok ? '<fg=green>TAMAM</> ' : '<fg=red>HATA</> ').$detail);
    }

    /** Dağıtımı durdurmayan uyarı. */
    private function note(bool $ok, string $label, string $detail): void
    {
        $this->components->twoColumnDetail($label, ($ok ? '<fg=green>TAMAM</> ' : '<fg=yellow>UYARI</> ').$detail);
    }
}
