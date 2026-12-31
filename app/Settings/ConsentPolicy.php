<?php

namespace App\Settings;

use App\Models\SettingSection;

/**
 * Ziyaretçi izinlerinin geçerli olduğu politika dönemi.
 *
 * İzin isteyen bir servis eklendiğinde, kategorisi değiştiğinde veya yönetici
 * politika sürümünü değiştirdiğinde dönem ilerler ve eski izinler geçersiz olur.
 * Dönem yalnızca ileri gider: ayar geri alınsa da eski izinler yeniden canlanmaz.
 */
class ConsentPolicy
{
    public function __construct(private readonly Settings $settings) {}

    public function refresh(): void
    {
        $meta = $this->settings->meta('gizlilik');
        $services = collect(app(ConsentServices::class)->active())->mapWithKeys(fn (array $service) => [
            $service['key'] => implode(',', $service['categories']),
        ])->all();
        $label = (string) $this->settings->live('gizlilik')['policy_version'];

        $expanded = array_diff_assoc($services, $meta['services'] ?? []) !== [];

        if ($expanded || $label !== ($meta['label'] ?? $label)) {
            $meta['epoch'] = ($meta['epoch'] ?? 1) + 1;
        }

        SettingSection::query()->where('key', 'gizlilik')->update(['meta' => json_encode([
            'epoch' => $meta['epoch'] ?? 1, 'services' => $services, 'label' => $label,
        ])]);
        $this->settings->reload();
    }

    /** Tercih çerezinde ve kayıtta duran sürüm: yöneticinin adı ve ilerleyen dönem. */
    public function version(): string
    {
        return $this->settings->live('gizlilik')['policy_version'].'.'.($this->settings->meta('gizlilik')['epoch'] ?? 1);
    }
}
