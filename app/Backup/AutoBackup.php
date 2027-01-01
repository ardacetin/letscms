<?php

namespace App\Backup;

use App\Settings\Settings;

/**
 * Cron gerektirmeyen otomatik yedek: süresi geldiyse, paneli açan ilk kullanıcının yanıtı
 * gönderildikten sonra alınır. Panel açılmadığında içerik de değişmez.
 */
class AutoBackup
{
    private const PERIODS = ['gunluk' => 86400, 'haftalik' => 7 * 86400];

    /** Alınamayan yedek her istekte yeniden denenmez. */
    private const RETRY = 3600;

    public function __construct(private readonly Settings $settings, private readonly Backups $backups, private readonly string $status) {}

    public function runIfDue(): void
    {
        $options = $this->settings->live('yedekleme');
        $period = self::PERIODS[$options['auto']] ?? null;

        if ($period === null || ($this->backups->newest('otomatik') ?? 0) > time() - $period || ($this->state()['deneme'] ?? 0) > time() - self::RETRY) {
            return;
        }

        $this->remember(null);

        try {
            $this->backups->create('otomatik', $options['media']);
            $this->backups->prune();
        } catch (BackupFailed $problem) {
            $this->remember($problem->getMessage());
        }
    }

    /** @return array{on: bool, last: ?int, next: ?int} yayındaki ayara göre son ve sıradaki yedek */
    public function status(): array
    {
        $period = self::PERIODS[$this->settings->live('yedekleme')['auto']] ?? null;
        $last = $this->backups->newest('otomatik');

        return ['on' => $period !== null, 'last' => $last, 'next' => $period === null ? null : max(($last ?? 0) + $period, $this->problem() === null ? 0 : $this->state()['deneme'] + self::RETRY)];
    }

    /** Son deneme başarısızsa nedeni. */
    public function problem(): ?string
    {
        return $this->settings->live('yedekleme')['auto'] === 'kapali' ? null : $this->state()['hata'] ?? null;
    }

    private function remember(?string $problem): void
    {
        @file_put_contents($this->status, json_encode(['deneme' => time(), 'hata' => $problem]), LOCK_EX);
    }

    private function state(): array
    {
        return is_file($this->status) ? (array) json_decode((string) file_get_contents($this->status), true) : [];
    }
}
