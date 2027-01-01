<?php

namespace App\WordPress;

use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Site\Languages;
use Illuminate\Support\Str;

/** Dışa aktarım dosyasındaki kayıtları ara tabloya alır. Siteye henüz bir şey eklenmez. */
class Reader
{
    /** WordPress'in ve eklentilerin kendi kayıtları: ziyaretçinin gördüğü içerik değildir, sayılır ve geçilir. */
    private const TECHNICAL = [
        'revision', 'custom_css', 'customize_changeset', 'oembed_cache', 'user_request', 'wp_template', 'wp_template_part', 'wp_global_styles',
        'wp_font_family', 'wp_font_face', 'wp_sync_storage', 'acf-field', 'acf-field-group', 'acf-post-type', 'acf-taxonomy', 'acf-ui-options-page',
        'elementor_library', 'elementor_snippet', 'e-landing-page', 'elementor_font', 'elementor_icons', 'et_pb_layout', 'et_theme_builder', 'et_template',
        'et_header_layout', 'et_body_layout', 'et_footer_layout', 'vc_grid_item', 'vc4_templates', 'fusion_template', 'fusion_element', 'fusion_icons',
        'mc4wp-form', 'nf_sub', 'flamingo_contact', 'flamingo_inbound', 'flamingo_outbound', 'feedback', 'wpforms_log', 'wpforms-template',
        'scheduled-action', 'shop_order', 'shop_order_refund', 'shop_coupon', 'shop_subscription', 'product_variation', 'polylang_mo', 'amp_validated_url',
        'jp_pay_order', 'jp_mem_plan', 'tablepress_table', 'popup', 'popup_theme', 'cookielawinfo', 'attachment_taxonomy',
    ];

    public function __construct(private readonly Files $files) {}

    /** @param list<string> $names aynı siteden alınmış dosyalar */
    public function start(array $names): WordPressImport
    {
        $channels = array_map(fn (string $name) => (new Export($this->files->readable($name)))->channel(), $names);
        $sites = array_unique(array_column($channels, 'site'));
        count($sites) === 1 && $sites[0] !== '' || throw new ImportFailed(__('Dosyalar tek bir WordPress sitesinden alınmış olmalı.'));
        $info = $channels[0];
        $info['authors'] = array_merge(...array_column($channels, 'authors'));
        WordPressRecord::query()->whereNotNull('data')->update(['data' => null]);

        return WordPressImport::query()->create([
            'site' => Str::limit($sites[0], 190, ''), 'status' => 'okunuyor', 'files' => $names, 'info' => $info + ['dosya' => 0, 'sayac' => [], 'teknik' => []],
        ]);
    }

    public function step(WordPressImport $import, float $deadline): void
    {
        $index = $import->info['dosya'];
        $name = $import->files[$index] ?? null;

        if ($name === null) {
            $import->forceFill(['status' => 'hazir', 'position' => 0])->save();

            return;
        }

        foreach ((new Export($this->files->readable($name)))->items($import->position) as $position => $item) {
            $this->keep($import, $item);
            $import->position = $position + 1;

            if (microtime(true) > $deadline) {
                $import->save();

                return;
            }
        }

        $import->info = ['dosya' => $index + 1] + $import->info;
        $import->position = 0;
        $import->save();
    }

    private function keep(WordPressImport $import, array $item): void
    {
        $import->count('yorum', $item['comments']);

        if ($item['id'] < 1 || in_array($item['status'], ['trash', 'auto-draft'], true)) {
            $import->count('cop');

            return;
        }

        if (in_array($item['type'], self::TECHNICAL, true)) {
            $info = $import->info;
            $info['teknik'][$item['type']] = ($info['teknik'][$item['type']] ?? 0) + 1;
            $import->info = $info;

            return;
        }

        [$locale, $group] = $this->language($import, $item);
        $record = WordPressRecord::query()->firstOrNew(['site' => $import->site, 'source' => 'wp:'.$item['id']]);
        $kept = $record->target_id !== null && $record->target() !== null;
        $record->forceFill([
            'import_id' => $import->id, 'type' => $item['type'], 'title' => $item['title'], 'link' => $item['type'] === 'attachment' && $item['url'] !== '' ? $item['url'] : $item['link'],
            'address' => match ($item['type']) {
                'attachment' => Address::file($item['url'] ?: $item['link']),
                'wpcf7_contact_form' => isset($item['meta']['_hash']) ? Address::form($item['meta']['_hash']) : null,
                default => Address::content($item['link']),
            },
            'locale' => $locale, 'translations' => $group, 'data' => $item,
            'status' => $kept ? WordPressRecord::DONE : WordPressRecord::WAITING,
        ] + ($kept ? [] : ['target_type' => null, 'target_id' => null, 'note' => null]))->save();
    }

    /** Polylang ve WPML dilin ve çevirilerin kaydını dosyaya yazar; yoksa adresteki dil ön ekine bakılır. @return array{?string, ?string} */
    private function language(WordPressImport $import, array $item): array
    {
        $terms = array_column($item['terms'], 1, 0);
        $group = $terms['post_translations'] ?? $item['meta']['_wpml_import_translation_group'] ?? null;
        $code = $terms['language'] ?? $item['meta']['_wpml_import_language_code'] ?? null;

        if ($code === null) {
            $path = Str::after((string) parse_url($item['link'], PHP_URL_PATH), (string) parse_url($import->site, PHP_URL_PATH));
            $code = preg_match('#^/?([a-z]{2})(/|$)#', $path, $match) && isset(Languages::available()[$match[1]]) ? $match[1] : null;
        }

        return [$code === null ? null : strtolower(substr($code, 0, 2)), $group === null || $group === '' ? null : Str::limit((string) $group, 100, '')];
    }
}
