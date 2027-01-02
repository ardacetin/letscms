<?php

namespace App\WordPress;

use DOMElement;
use Generator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Throwable;
use XMLReader;

/**
 * WordPress'in "Araçlar > Dışa aktar" dosyası (WXR). Büyük dosya belleğe alınmaz, kayıt kayıt okunur.
 * Dosya güvenilmez: belge türü bildirimi (dolayısıyla dış varlık) kabul edilmez, ağa çıkılmaz.
 */
class Export
{
    /** Kayıtla birlikte saklanan ek bilgiler. Gerisi eklentilerin kendi verisidir. */
    private const META = [
        '_wp_attachment_image_alt', '_thumbnail_id', '_elementor_edit_mode', '_wp_page_template', '_hash',
        '_menu_item_type', '_menu_item_menu_item_parent', '_menu_item_object', '_menu_item_object_id', '_menu_item_url',
        '_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_meta-robots-noindex', '_yoast_wpseo_primary_category',
        'rank_math_title', 'rank_math_description', 'rank_math_robots', 'rank_math_primary_category',
        '_aioseo_title', '_aioseo_description', '_seopress_titles_title', '_seopress_titles_desc', '_seopress_robots_index', '_seopress_robots_primary_cat',
        '_wpml_import_language_code', '_wpml_import_translation_group',
    ];

    private const WRONG = 'Bu dosya WordPress dışa aktarım dosyası değil. WordPress panelinde Araçlar > Dışa aktar ekranından "Tüm içerik" seçip indirin.';

    public function __construct(private readonly string $file) {}

    /** @return array{site: string, title: string, tagline: string, language: string, authors: array<string, string>} */
    public function channel(): array
    {
        $info = ['site' => '', 'home' => '', 'title' => '', 'tagline' => '', 'language' => '', 'version' => '', 'authors' => []];
        $names = ['title' => 'title', 'description' => 'tagline', 'language' => 'language', 'wp:base_site_url' => 'site', 'wp:base_blog_url' => 'home', 'wp:wxr_version' => 'version'];
        $reader = $this->open();

        while ($this->next($reader) && $reader->name !== 'item') {
            if (isset($names[$reader->name]) && $reader->depth === 2 && $info[$names[$reader->name]] === '') {
                $info[$names[$reader->name]] = Str::limit(self::plain($reader->readString()), 300, '');
            } elseif ($reader->name === 'wp:author') {
                $author = self::children(@$reader->expand());
                // E-posta adresi ve kullanıcı numarası alınmaz.
                $info['authors'][$author['wp:author_login'] ?? ''] = self::plain($author['wp:author_display_name'] ?? '');
            }
        }

        $reader->close();
        $info['version'] !== '' || throw new ImportFailed(__(self::WRONG));
        $info['site'] = rtrim($info['home'] ?: $info['site'], '/');
        unset($info['home'], $info['version']);

        return $info;
    }

    /** @return Generator<int, array<string, mixed>> sıra => kayıt; ilk $skip kayıt atlanır */
    public function items(int $skip = 0): Generator
    {
        $reader = $this->open();
        $found = false;

        while ($this->next($reader)) {
            if ($found = $reader->name === 'item') {
                break;
            }
        }

        for ($index = 0; $found; $index++) {
            if ($index >= $skip) {
                yield $index => $this->item(@$reader->expand() ?: throw self::broken());
            }

            libxml_clear_errors();
            $found = @$reader->next('item');
            $error = libxml_get_last_error();
            ! $found && $error && $error->level === LIBXML_ERR_FATAL && throw self::broken();
        }

        $reader->close();
    }

    private function open(): XMLReader
    {
        libxml_use_internal_errors(true);
        libxml_clear_errors();
        $reader = @XMLReader::open($this->file, null, LIBXML_NONET | LIBXML_PARSEHUGE | LIBXML_COMPACT);

        return $reader instanceof XMLReader ? $reader : throw new ImportFailed(__(self::WRONG));
    }

    /** Sonraki açılış etiketi. */
    private function next(XMLReader $reader): bool
    {
        while (@$reader->read()) {
            $reader->nodeType === XMLReader::DOC_TYPE && throw new ImportFailed(__(self::WRONG));

            if ($reader->nodeType === XMLReader::ELEMENT) {
                return $reader->depth > 0 || $reader->name === 'rss' ? true : throw new ImportFailed(__(self::WRONG));
            }
        }

        libxml_get_last_error() && throw self::broken();

        return false;
    }

    private static function broken(): ImportFailed
    {
        return new ImportFailed(__('Dosyanın XML yapısı bozuk veya dosya eksik inmiş. WordPress\'ten yeniden indirin.'));
    }

    private function item(DOMElement $node): array
    {
        $item = self::children($node);
        $meta = $fields = $raw = $marked = $terms = $oldSlugs = [];
        $comments = 0;

        foreach ($node->childNodes as $child) {
            if (! $child instanceof DOMElement) {
                continue;
            }

            if ($child->nodeName === 'category') {
                $terms[] = [$child->getAttribute('domain'), rawurldecode($child->getAttribute('nicename')), Str::limit(self::plain($child->textContent), 200, '')];
            } elseif ($child->nodeName === 'wp:postmeta') {
                ['wp:meta_key' => $key, 'wp:meta_value' => $value] = self::children($child) + ['wp:meta_key' => '', 'wp:meta_value' => ''];

                // ACF, "alan" adlı her alanın yanına "_alan" => "field_..." yazar; sayı ve tarih de böyle tanınır.
                if (preg_match('/^field_[0-9a-z]+$/', $value) && str_starts_with($key, '_')) {
                    $marked[substr($key, 1)] = true;
                } elseif (strlen($value) <= 20_000 && ! str_starts_with($key, '_')) {
                    $raw[$key] = $value;
                }

                if ($key === '_wp_old_slug') {
                    $oldSlugs[] = rawurldecode($value);
                } elseif (in_array($key, self::META, true)) {
                    $meta[$key] = Str::limit($value, 5000, '');
                } elseif ($key === '_form') {
                    $meta[$key] = Str::limit($value, 100_000, '');
                } elseif ($key === '_mail') {
                    // Posta ayarından yalnızca alıcı alınır.
                    $meta['alici'] = preg_match('/"recipient";s:\d+:"([^"]*)"/', $value, $match) ? $match[1] : '';
                } elseif (! str_starts_with($key, '_') && $key !== '' && self::readable($value)) {
                    $fields[$key] = $value;
                }
            } elseif ($child->nodeName === 'wp:comment') {
                $comments++;
            }
        }

        return [
            'id' => (int) ($item['wp:post_id'] ?? 0),
            'type' => Str::limit($item['wp:post_type'] ?? 'post', 60, ''),
            'title' => Str::limit(self::plain($item['title'] ?? ''), 200, ''),
            'link' => Str::limit(trim($item['link'] ?? ''), 2000, ''),
            'url' => trim($item['wp:attachment_url'] ?? ''),
            'slug' => rawurldecode($item['wp:post_name'] ?? ''),
            'parent' => (int) ($item['wp:post_parent'] ?? 0),
            'order' => (int) ($item['wp:menu_order'] ?? 0),
            'status' => $item['wp:status'] ?? '',
            'locked' => ($item['wp:post_password'] ?? '') !== '',
            'date' => self::date($item['wp:post_date_gmt'] ?? '', 'UTC') ?? self::date($item['wp:post_date'] ?? '', (string) config('site.timezone')),
            'author' => $item['dc:creator'] ?? '',
            'content' => $item['content:encoded'] ?? '',
            'excerpt' => $item['excerpt:encoded'] ?? '',
            'terms' => $terms, 'meta' => $meta, 'fields' => $fields, 'acf' => array_filter(array_map(self::value(...), array_intersect_key($raw, $marked)), fn (string|array|null $value) => $value !== null), 'old_slugs' => array_values(array_unique($oldSlugs)), 'comments' => $comments,
        ];
    }

    /** @return array<string, string> her etiketin ilk değeri */
    private static function children(DOMElement|false $node): array
    {
        $node instanceof DOMElement || throw self::broken();
        $values = [];

        foreach ($node->childNodes as $child) {
            if ($child instanceof DOMElement) {
                $values[$child->nodeName] ??= $child->textContent;
            }
        }

        return $values;
    }

    /** Özel alan, okunabilir bir metin mi? Dizi, numara ve ayar değerleri içerik değildir. */
    /** ACF değeri: düz metin veya seçim listesi. İç içe yapı aktarılmaz. @return string|list<string>|null */
    private static function value(string $value): string|array|null
    {
        $value = trim($value);

        if (preg_match('/^a:\d+:\{/', $value)) {
            $list = @unserialize($value, ['allowed_classes' => false, 'max_depth' => 2]);
            $list = is_array($list) && array_all($list, fn (mixed $item) => is_scalar($item)) ? array_values(array_filter(array_map(fn (mixed $item) => self::plain((string) $item), $list), filled(...))) : [];

            return $list ?: null;
        }

        return $value === '' || preg_match('/^([Osbid]:\d+[:;]|[{\[])/', $value) ? null : $value;
    }

    private static function readable(string $value): bool
    {
        $value = trim($value);

        return $value !== '' && mb_strlen($value) <= 2000 && preg_match('/\pL{2}/u', $value) === 1
            && ! preg_match('/^([aOsbid]:\d+[:;]|[{\[]|field_[0-9a-f]+$|(yes|no|on|off|true|false|default|none)$)/', $value);
    }

    private static function date(string $value, string $timezone): ?string
    {
        if ($value === '' || str_starts_with($value, '0000')) {
            return null;
        }

        try {
            return Carbon::parse($value, $timezone)->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    public static function plain(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5)));
    }
}
