<?php

namespace Tests\Support;

use App\Settings\Publisher;
use App\Settings\Settings;

/** Panel ayarlarını, panelin kullandığı yayın yolundan değiştirir. */
trait ManagesSettings
{
    protected function draftSettings(string $section, array $values): void
    {
        $settings = app(Settings::class);
        app(Publisher::class)->saveDraft($section, $values + ($settings->draft($section) ?? $settings->live($section)));
    }

    protected function publishSettings(string $section, array $values): void
    {
        $this->draftSettings($section, $values);
        app(Publisher::class)->publish([$section]);
    }

    /** @param array<string, array> $sections birlikte yayımlanacak bölümler */
    protected function publishTogether(array $sections): void
    {
        foreach ($sections as $section => $values) {
            $this->draftSettings($section, $values);
        }

        app(Publisher::class)->publish(array_keys($sections));
    }

    /** İzin isteyen bir servisin yayımlanabilmesi için gereken en küçük ayar. */
    protected function connectServices(array $integrations): void
    {
        $page = $this->page('Çerez politikası', 'cerez-politikasi');
        $privacy = ['enabled' => true, 'reviewed' => true, 'policy_page' => (string) $page->id];
        $this->draftSettings('gizlilik', $privacy);
        $this->draftSettings('entegrasyonlar', $integrations);
        $publisher = app(Publisher::class);

        // Panelin "Önerilen satırları envantere ekle" düğmesiyle aynı yol.
        for ($i = 0; $i < 8 && $problems = array_filter($publisher->problems(['gizlilik', 'entegrasyonlar']), fn ($problem) => isset($problem->fix['gizlilik'])); $i++) {
            $this->draftSettings('gizlilik', reset($problems)->fix['gizlilik']);
        }

        $publisher->publish(['gizlilik', 'entegrasyonlar']);
    }
}
