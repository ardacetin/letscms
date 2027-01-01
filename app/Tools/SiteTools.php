<?php

namespace App\Tools;

use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Settings\Sections\QuickContact;
use App\Settings\Sections\Tool;
use App\Settings\Settings;
use App\Site\Site;
use App\Support\ExternalUrl;
use App\Support\SiteUrls;

/** Panelden yönetilen araçların bu sayfadaki hâli. Kapalı araç hiçbir dosya veya öğe üretmez. */
class SiteTools
{
    public function __construct(
        private readonly Settings $settings,
        private readonly Site $site,
        private readonly SiteUrls $urls,
        private readonly Consent $consent,
    ) {}

    public function for(Page|Article|Entry|Type|null $item, bool $preview = false): ToolSet
    {
        $locale = app()->getLocale();
        $shows = fn (string $key) => ToolScope::shows($this->settings->section($key), $item, $locale);

        return new ToolSet(
            announcement: $shows('duyuru') ? $this->announcement($locale) : null,
            buttons: array_values(array_filter([
                $shows('erisilebilirlik') && $this->settings->get('erisilebilirlik.controls') !== [] ? $this->button('erisilebilirlik', 'site.tools.accessibility') : null,
                $shows('hizli-iletisim') ? $this->contact($locale) : null,
                $shows('yukari-don') ? $this->button('yukari-don', 'site.tools.top') + ['threshold' => $this->settings->get('yukari-don.threshold')] : null,
            ])),
            // Çerez kararı araçların sayfa ve zaman kurallarına bağlı değildir; hiçbir sayfada atlanmaz.
            consent: $this->consent->view($preview),
        );
    }

    private function announcement(string $locale): ?array
    {
        $band = $this->settings->section('duyuru');
        $text = $this->settings->text('duyuru.text');

        if ($text === '') {
            return null;
        }

        $page = filled($band['link_page']) ? Page::query()->published()->withActiveTranslations($locale)->with('slugs')->find($band['link_page']) : null;
        $url = $page ? $this->urls->page($page, $locale) : (blank($band['link_page']) ? ExternalUrl::clean($band['link_url']) : null);
        $title = $this->settings->text('duyuru.title');

        return array_intersect_key($band, array_flip(['icon', 'tone', 'size', 'position', 'padding_y', 'mobile', 'dismissible', 'repeat'])) + [
            'title' => $title,
            'text' => $text,
            'link' => $url === null ? null : ['url' => $url, 'label' => $this->settings->text('duyuru.link_label') ?: (string) ($page?->title ?? $url)],
            // İçerik değişince kimlik de değişir; kapatılmış eski duyuru yenisini gizlemez.
            'id' => substr(sha1($title.$text.$url), 0, 12),
            'days' => $band['repeat'] === 'gun' ? $band['repeat_days'] : 365,
            'store' => $this->store('duyuru'),
        ];
    }

    private function contact(string $locale): ?array
    {
        $channels = QuickContact::channels($this->settings->section('hizli-iletisim'), $this->settings->section('genel'), $locale);

        return $channels === [] ? null : $this->button('hizli-iletisim', 'site.tools.contact') + ['channels' => $channels];
    }

    private function button(string $key, string $fallback): array
    {
        $tool = $this->settings->section($key);
        // Simgesi kaldırılan ve metni yazılmayan düğme boş kalmaz.
        $label = $this->settings->text("$key.label") ?: ($tool['icon'] === 'yok' ? __($fallback) : '');
        $name = $this->settings->text("$key.accessible_name");

        $button = array_intersect_key($tool, array_flip(['icon', 'size', 'tone', 'position', 'offset_x', 'offset_y', 'mobile', 'priority'])) + [
            'key' => $key,
            'label' => $label,
            'name' => $name !== '' && Tool::speaks($name, $label) ? $name : ($label ?: __($fallback)),
        ];

        return $key !== 'erisilebilirlik' ? $button : $button + [
            'title' => $this->settings->textOrDefault('erisilebilirlik.title') ?: __('site.accessibility.title'),
            'text' => $this->settings->textOrDefault('erisilebilirlik.text'),
            'theme' => $tool['theme'],
            'controls' => $tool['controls'],
            'days' => (int) $tool['storage_days'],
            'store' => $this->store('erisim'),
        ];
    }

    /** Tarayıcıdaki kayıt adı siteye özgüdür. */
    private function store(string $name): string
    {
        return $name.'_'.str_replace('-', '_', $this->site->key());
    }
}
