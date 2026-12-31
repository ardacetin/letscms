<?php

namespace App\Install;

use App\Site\Release;
use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Kurulumun tamamlanıp tamamlanmadığını bilir. Tamamlanan sürüm bir işaret dosyasında
 * durur; olağan isteklerde veritabanına ayrıca sorulmaz.
 */
class Installation
{
    /** Tablolar kurulurken açıktır; ayarlar henüz yokken varsayılanlar kullanılır. */
    public bool $running = false;

    public function __construct(private readonly string $marker) {}

    public function ready(): bool
    {
        $installed = $this->installedVersion();

        if ($installed === Release::current()) {
            return true;
        }

        try {
            $ready = $this->hasAdmin() && ! $this->hasPendingMigrations();
        } catch (Throwable) {
            // Kurulu sitede veritabanı kesintisi kurulum ekranını açmaz.
            return $installed !== null;
        }

        if ($ready) {
            $this->markReady();
        }

        return $ready;
    }

    public function markReady(): void
    {
        @file_put_contents($this->marker, json_encode(['version' => Release::current(), 'date' => now()->toIso8601String()]), LOCK_EX);
    }

    public function hasAdmin(): bool
    {
        $users = config('twill.users_table', 'twill_users');

        return Schema::hasTable($users) && DB::table($users)->where('role', 'SUPERADMIN')->whereNull('deleted_at')->exists();
    }

    /** Ayarlar daha önce yazıldıysa site adı kurulumda yeniden sorulmaz. */
    public function hasSettings(): bool
    {
        return Schema::hasTable('setting_sections') && DB::table('setting_sections')->exists();
    }

    /** Başka bir uygulamanın tabloları varsa kurulum o veritabanına dokunmaz. */
    public function databaseIsForeign(): bool
    {
        if (Schema::getTableListing(DB::getDatabaseName()) === [] || $this->hasAdmin()) {
            return false;
        }

        return ! Schema::hasTable('migrations') || array_diff($this->migrator()->getRepository()->getRan(), $this->migrations()) !== [];
    }

    private function hasPendingMigrations(): bool
    {
        return array_diff($this->migrations(), $this->migrator()->getRepository()->getRan()) !== [];
    }

    /** @return list<string> bu sürümün getirdiği migration adları */
    private function migrations(): array
    {
        return array_keys($this->migrator()->getMigrationFiles([database_path('migrations'), ...$this->migrator()->paths()]));
    }

    private function migrator(): Migrator
    {
        return app('migrator');
    }

    private function installedVersion(): ?string
    {
        $data = is_file($this->marker) ? json_decode((string) file_get_contents($this->marker), true) : null;

        return $data['version'] ?? null;
    }
}
