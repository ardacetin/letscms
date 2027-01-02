<?php

namespace App\Settings\Sections;

use App\Enums\PanelArea;
use App\Settings\Field;
use App\Settings\Secrets;
use App\Settings\Section;
use App\Webhook\Event;
use Closure;

/** Sitede bir şey olunca başka bir yazılıma haber veren adresler. */
class Webhooks extends Section
{
    public const SLOTS = 3;

    public function key(): string
    {
        return 'webhook';
    }

    public function title(): string
    {
        return 'Bildirimler (webhook)';
    }

    public function area(): PanelArea
    {
        return PanelArea::Administration;
    }

    public function description(): string
    {
        return __('Seçilen olaylarda verdiğiniz adrese imzalı bir bildirim gider. Form bildiriminde yalnızca formun adı ve zamanı bulunur, ziyaretçinin yazdıkları bulunmaz. Gidenler "Bildirim kayıtları" ekranındadır.');
    }

    protected function places(): array
    {
        return array_fill_keys(array_keys($this->groups()), ['yok', 'Seçtiğiniz olaylar olunca bildirimin gideceği yazılım.']);
    }

    protected function groups(): array
    {
        $groups = [];

        for ($slot = 1; $slot <= self::SLOTS; $slot++) {
            $groups["$slot. adres"] = [
                Field::toggle("enabled_$slot", 'Bu adrese bildirim gönder')->siteOnly(),
                Field::text("name_$slot", 'Ad', 80)->siteOnly()->placeholder('Bülten yazılımı'),
                Field::text("url_$slot", 'Adres', 1000)->siteOnly()->placeholder('https://')
                    ->rules('regex:#^https://([a-z0-9-]+\.)+[a-z]{2,63}(:443)?(/[^\s"<>\\\\]*)?$#i')
                    ->note('Yalnızca internete açık https:// adresleri. İç ağ adresleri ve yönlendirmeler kabul edilmez.'),
                Field::choices("events_$slot", 'Olaylar', Event::options())->siteOnly(),
                Field::secret("secret_$slot", "$slot. imza anahtarı")
                    ->rules(function (string $attribute, mixed $value, Closure $fail) {
                        if (! preg_match('/^whsec_[A-Za-z0-9+\/]{32,88}={0,2}$/', (string) $value)) {
                            $fail(__('İmza anahtarı whsec_ ile başlamalı ve ardından base64 metin gelmeli.'));
                        }
                    })
                    ->note('Alıcı, bildirimin bu siteden geldiğini bununla doğrular. Alıcı bir anahtar vermediyse şunu hem buraya hem alıcıya yazın: :key (her açılışta yenisi önerilir; kaydettikten sonra gösterilmez).', ['key' => 'whsec_'.base64_encode(random_bytes(32))]),
            ];
        }

        return $groups;
    }

    /** Bildirim gidecek mi: adres açık ve bilgileri tam. */
    public static function ready(array $content, int $slot): bool
    {
        return $content["enabled_$slot"] && filled($content["url_$slot"]) && $content["events_$slot"] !== [] && Secrets::exists($content["secret_$slot"]);
    }

    public function notices(array $content, callable $all): array
    {
        return collect(range(1, self::SLOTS))->filter(fn (int $slot) => $content["enabled_$slot"] && ! self::ready($content, $slot))
            ->map(fn (int $slot) => __(':slot. adrese henüz bildirim gitmiyor. Adres, en az bir olay ve imza anahtarı gerekli.', ['slot' => $slot]))->values()->all();
    }
}
