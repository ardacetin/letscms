<?php

namespace Tests\Support;

use App\Settings\Field;
use App\Settings\Publisher;
use App\Settings\SectionRegistry;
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

    /** Panel formunun gönderdiği biçimde kaydeder. */
    protected function save(string $section, array $values, array $query = [], string $type = 'taslak')
    {
        $settings = app(Settings::class);
        $content = $values + ($settings->draft($section) ?? $settings->live($section));
        $payload = ['repeaters' => [], 'medias' => [], 'cmsSaveType' => $type];

        foreach (app(SectionRegistry::class)->find($section)->fields() as $name => $field) {
            match ($field->type) {
                'repeater' => $payload['repeaters'][$name] = $content[$name],
                'media' => $payload['medias'][$name] = $content[$name],
                'secret' => isset($values[$name]) ? $payload[Field::input($name)] = $values[$name] : null,
                default => $payload[Field::input($name)] = $content[$name],
            };
        }

        return $this->putJson("/admin/ayarlar/$section".($query ? '?'.http_build_query($query) : ''), $payload);
    }

    /** Panelin yayın düğmesi. */
    protected function publish(string $section, array $together = [])
    {
        return $this->post("/admin/ayarlar/$section/yayin", ['birlikte' => $together]);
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
