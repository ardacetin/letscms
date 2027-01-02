<?php

namespace App\WordPress;

use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;

/**
 * Sayfa oluşturucuların (WPBakery, Divi, Elementor, Gutenberg) ürettiği HTML'i okur: satır, sütun,
 * zemin rengi, kutu, sekme ve düğme. Eklentiye özgü adlar yalnızca burada geçer; Converter sonucu bloğa çevirir.
 */
class Layout
{
    private const COLUMN = '/(?<![\w-])(vc_col-(?:sm|md|lg)-[\d\/]+|vc_column_container|et_pb_column(?:_\d_\d)?|elementor-column|wp-block-column|fusion-layout-column|col-(?:sm|md|lg)-\d+)(?![\w-])/';

    private const ROW = '/(?<![\w-])(vc_row|et_pb_row|wp-block-columns|elementor-container|elementor-row|fusion-builder-row|fusion-row|row)(?![\w-])/';

    /** İçeriği olmayan süs, yükleyici ve ekran okuyucu yinelemeleri. */
    private const NOISE = 'script,style,noscript,template,svg,.screen-reader-text,.sr-only,.divider,.divider-wrap,.vc_empty_space,.vc_separator,.wp-block-spacer,.elementor-spacer,.nectar-shape-divider-wrap,.nectar-next-section-wrap,.elementor-background-overlay,.social,i[class*="fa"],i[class*="icon"],.elementor-icon,.nectar_icon_wrap';

    private const BUTTONS = 'a.nectar-button,.nectar-cta a,.wp-block-button a,a.wp-element-button,a.elementor-button,a.et_pb_button,a.vc_btn3,a.vc_general,a.fusion-button,a.button,a.btn';

    private const LISTS = '.nectar-post-grid-wrap,.nectar-post-grid,.nectar-blog-wrap,.blog-recent,.wp-block-latest-posts,.elementor-posts-container,.et_pb_posts,.fusion-blog-shortcode,.fusion-recent-posts';

    /** Bileşenleri Converter'ın tanıdığı etiketlere indirir. */
    public static function prepare(Element $body): void
    {
        foreach (self::all($body, 'img') as $image) {
            $real = $image->getAttribute('data-nectar-img-src') ?: $image->getAttribute('data-src') ?: $image->getAttribute('data-lazy-src') ?: $image->getAttribute('data-orig-file');
            $real && preg_match('#^(https?:)?/#', $real) && $image->setAttribute('src', $real);
        }

        // Yazısı olan bağlantının ekran okuyucu metni, kutunun başka yazısı yoksa adıdır.
        foreach (self::all($body, '.nectar-fancy-box,.et_pb_blurb,.elementor-flip-box,.wp-block-cover') as $box) {
            self::card($box);
        }

        foreach (self::all($body, self::LISTS) as $list) {
            $list->isConnected && self::posts($list);
        }

        foreach (self::all($body, '.wpb_tabs_nav,.et_pb_tabs_controls,.elementor-tabs-wrapper,.vc_tta-tabs-list') as $nav) {
            self::tabs($nav, $body);
        }

        foreach ([['.toggle', '.toggle-title'], ['.et_pb_toggle', '.et_pb_toggle_title'], ['.elementor-accordion-item,.elementor-toggle-item', '.elementor-tab-title'], ['.vc_tta-panel', '.vc_tta-panel-title'], ['.vc_toggle', '.vc_toggle_title'], ['.fusion-panel', '.panel-title']] as [$item, $title]) {
            foreach (self::all($body, $item) as $toggle) {
                ($head = $toggle->querySelector($title)) && self::details($toggle, trim($head->textContent), $head);
            }
        }

        foreach (self::all($body, self::NOISE) as $node) {
            $node->remove();
        }

        foreach (self::all($body, self::BUTTONS) as $link) {
            if ($link->isConnected && $link->querySelector('img') === null && trim($link->textContent) !== '') {
                self::swap($link, 'x-dugme', ['href' => $link->getAttribute('href')]);
            }
        }
    }

    /** İçerik bir sayfa oluşturucudan mı geliyor? Böyle sayfalar kendi başlığını taşır. */
    public static function built(string $content): bool
    {
        return preg_match('/\[(vc_row|et_pb_section|fusion_builder_container|av_section)\b|<!-- wp:divi\/|class="[^"]*\b(vc_row|et_pb_section|elementor-section|e-con|fusion-builder-row)\b/', $content) === 1;
    }

    /** Gutenberg'in sütun ve zeminli bölümleri; renkler yalnızca sayfanın stil dosyasında yazar. */
    public static function arranged(string $content): bool
    {
        return preg_match('/<!-- wp:(columns|group|cover)\b/', $content) === 1;
    }

    /** İçerik kendi ana başlığıyla mı açılıyor? Öyleyse sayfa adı üstünde bir kez daha görünmez. */
    public static function titled(string $content): bool
    {
        $body = HTMLDocument::createFromString("<!doctype html><meta charset=utf-8><body>$content", LIBXML_NOERROR)->body;

        return array_find(self::all($body, 'h1,h2,h3,h4,h5,h6,p'), fn (Element $text) => trim($text->textContent) !== '')?->localName === 'h1';
    }

    /**
     * Temanın içerikten ayrı bastığı başlık bandı (renk veya görsel üstünde sayfa adı), içeriğin başına
     * eklenecek HTML olarak. Bant yoksa veya başlık zaten içerikteyse boş döner.
     */
    public static function header(string $page, string $content): string
    {
        $document = HTMLDocument::createFromString($page, LIBXML_NOERROR);
        $read = fn (string $text) => trim((string) preg_replace('/\s+/', ' ', $text));
        $inside = array_map(fn (Element $heading) => $read($heading->textContent), self::all(HTMLDocument::createFromString("<!doctype html><meta charset=utf-8><body>$content", LIBXML_NOERROR)->body, 'h1'));

        foreach (self::all($document->body, 'h1') as $heading) {
            $title = $read($heading->textContent);
            $band = null;

            for ($node = $heading->parentElement; $node !== null && $node !== $document->body && mb_strlen(trim($node->textContent)) < 600; $node = $node->parentElement) {
                preg_match('/(?<![a-z])(page-?header|page-?title|title-?bar|entry-header|page-?banner|page-?hero)/i', $node->getAttribute('id').' '.$node->getAttribute('class')) && $band = $node;
            }

            if ($title === '' || $band === null || in_array($title, $inside, true)) {
                continue;
            }

            $parts = [$band, ...self::all($band, '*')];
            $color = array_find(array_map(self::color(...), $parts), fn (?string $color) => $color !== null);
            $picture = array_find(self::all($band, 'img'), fn (Element $image) => (int) $image->getAttribute('width') === 0 || (int) $image->getAttribute('width') >= 600);
            $image = array_find(array_map(self::image(...), $parts), fn (?string $image) => $image !== null)
                ?? ($picture === null ? null : ($picture->getAttribute('data-src') ?: $picture->getAttribute('src')));

            if ($color === null && $image === null) {
                continue;
            }

            $text = self::first($band, '.subheader,.subtitle,.sub-title,[class*="subtitle"],p')?->textContent ?? '';
            $style = ($color === null ? '' : 'background-color: '.($color === 'tint' ? '#f5f5f5' : $color).';').($image === null ? '' : 'background-image: url('.str_replace(['(', ')', "'", '"', ' '], ['%28', '%29', '%27', '%22', '%20'], $image).');');

            return '<div class="vc_row" style="'.e($style).'"><h1>'.e($title).'</h1>'.(trim($text) === '' ? '' : '<p>'.e(trim($text)).'</p>').'</div>';
        }

        return '';
    }

    /**
     * Yan yana sütunları veya zemini olan bölüm; ikisi de yoksa null.
     *
     * @return array{columns: list<array{node: Element, width: ?int, color: ?string}>, color: ?string, image: ?string, middle: bool, full: bool, built: bool, top: int, bottom: int}|null
     */
    public static function section(Element $node): ?array
    {
        $class = (string) $node->getAttribute('class');
        $columns = preg_match(self::ROW, $class) ? self::columns($node) : [];
        $containers = preg_match('/(?<![\w-])e-con(?![\w-])/', $class) ? self::containers($node) : [];
        $columns = $columns ?: (count($containers) > 1 ? $containers : []);
        $background = self::first($node, '.row-bg', $columns) ?? self::parallax($node);
        $color = self::color($node) ?? ($background ? self::color($background) : null);
        $image = self::image($node) ?? ($background ? self::image($background) : null);

        if ($columns === [] && $color === null && $image === null) {
            return null;
        }

        $style = (string) $node->getAttribute('style');

        return [
            'columns' => array_map(fn (Element $column) => [
                'node' => $column, 'width' => self::width($column),
                'color' => self::color($column) ?? (($own = self::first($column, '.column-bg,.column-bg-overlay')) ? self::color($own) : null),
            ], $columns ?: [$node]),
            'color' => $color,
            'image' => $image,
            'middle' => preg_match('/content-middle|vertically-aligned-center|items-middle|align-items-center/', $class) === 1,
            'full' => preg_match('/full-width-content|vc_row-no-padding|alignfull|stretched/', $class) === 1,
            'built' => $columns !== [] && ! str_contains($class, 'wp-block-'),
            'top' => self::pixels($style, 'top'),
            'bottom' => self::pixels($style, 'bottom'),
        ];
    }

    /** Divi, kaydırılan zemini bölümün içinde ayrı bir kutuda tutar. */
    private static function parallax(Element $node): ?Element
    {
        $found = $node->querySelector('.et_parallax_bg');

        return $found?->closest('.et_pb_section,.et_pb_row,.et_pb_column,.et_pb_module') === $node ? $found : null;
    }

    public static function centered(Element $node): bool
    {
        if (preg_match('/(?<![\w-])(centered-text|text-center|has-text-align-center|elementor-align-center|et_pb_text_align_center|wpb_content_element_center)(?![\w-])/', (string) $node->getAttribute('class'))) {
            return true;
        }

        $texts = array_filter(self::all($node, 'h1,h2,h3,h4,h5,h6,p'), fn (Element $text) => trim($text->textContent) !== '');

        return $texts !== [] && array_all($texts, fn (Element $text) => preg_match('/text-align:\s*center/', (string) $text->getAttribute('style')) === 1
            || $text->closest('.has-text-align-center,.aligncenter,.text-center,.elementor-align-center,.et_pb_text_align_center') !== null);
    }

    /** "#rrggbb"; saydam ve beyaza yakın zemin yok sayılır. */
    public static function hex(string $value): ?string
    {
        $value = strtolower(trim($value));

        $value = ['black' => '#000000'][$value] ?? $value;

        if (preg_match('/^(#[0-9a-f]{6})([0-9a-f]{2})$/', $value, $solid)) {
            $value = hexdec($solid[2]) >= 128 ? $solid[1] : '';
        }

        if (preg_match('/^#([0-9a-f])([0-9a-f])([0-9a-f])$/', $value, $short)) {
            $value = "#$short[1]$short[1]$short[2]$short[2]$short[3]$short[3]";
        } elseif (preg_match('/^rgba?\(\s*(\d+)\D+(\d+)\D+(\d+)(?:\D+([\d.]+))?\s*\)$/', $value, $parts) && (float) ($parts[4] ?? 1) >= 0.5) {
            $value = sprintf('#%02x%02x%02x', min(255, $parts[1]), min(255, $parts[2]), min(255, $parts[3]));
        }

        return preg_match('/^#[0-9a-f]{6}$/', $value) && min(array_map(hexdec(...), str_split(substr($value, 1), 2))) < 250 ? $value : null;
    }

    private static function color(Element $node): ?string
    {
        $style = (string) $node->getAttribute('style');
        $class = (string) $node->getAttribute('class');

        // Degrade, düz rengin üstüne çizilir.
        foreach (['/background(?:-image)?:[^;]*linear-gradient\([^#;]*?(#[0-9a-f]{3,8}|rgba?\([^)]*\))/i', '/--row-bg-color:\s*([^;]+)/', '/background-color:\s*([^;]+)/', '/background:\s*(#[0-9a-f]{3,8}|rgba?\([^)]*\))/i'] as $pattern) {
            if (preg_match($pattern, $style, $match) && ($color = self::hex($match[1])) !== null) {
                return $color;
            }
        }

        // Gutenberg rengi temadaki adıyla yazar; rengin kendisi bilinmez, açık bant kullanılır.
        if (preg_match('/(?<![\w-])has-(?!white|base)[\w-]+-background-color(?![\w-])/', $class)) {
            return preg_match('/has-(black|contrast)-background-color/', $class) ? '#14181c' : 'tint';
        }

        return $node->getAttribute('data-has-bg-color') === 'true' ? self::hex((string) $node->getAttribute('data-bg-color')) : null;
    }

    private static function image(Element $node): ?string
    {
        $found = preg_match('/background(?:-image)?:[^;]*url\(\s*["\']?([^"\')]+)/i', (string) $node->getAttribute('style'), $match) ? $match[1]
            : (string) ($node->getAttribute('data-nectar-img-src') ?: $node->getAttribute('data-img'));

        return preg_match('#^(https?:)?/#', $found) ? $found : null;
    }

    /** @return list<Element> satırın kendi sütunları; iç içe satırın sütunları değil */
    private static function columns(Node $node): array
    {
        $found = [];

        foreach ($node->childNodes as $child) {
            if (! $child instanceof Element) {
                continue;
            }

            $class = (string) $child->getAttribute('class');

            if (preg_match(self::COLUMN, $class)) {
                $found[] = $child;
            } elseif (! preg_match(self::ROW, $class) || preg_match('/elementor-row/', $class)) {
                array_push($found, ...self::columns($child));
            }
        }

        return $found;
    }

    /** Elementor'un yeni kapsayıcıları: yan yana duran kutular, hepsi kapsayıcıysa sütundur. @return list<Element> */
    private static function containers(Element $node): array
    {
        $elements = fn (Element $parent) => array_values(array_filter(iterator_to_array($parent->childNodes), fn (Node $child) => $child instanceof Element));
        $children = $elements($node);

        if (count($children) === 1 && preg_match('/(?<![\w-])e-con-inner(?![\w-])/', (string) $children[0]->getAttribute('class'))) {
            $children = $elements($children[0]);
        }

        return array_all($children, fn (Element $child) => preg_match('/(?<![\w-])e-con(?![\w-])/', (string) $child->getAttribute('class')) === 1) ? $children : [];
    }

    /** On iki parçadan kaçı; bilinmiyorsa null. */
    private static function width(Element $column): ?int
    {
        $class = (string) $column->getAttribute('class');
        $parts = match (true) {
            preg_match('/vc_col-sm-(\d+)(?![\d\/])/', $class, $match) === 1, preg_match('/(?<![\w-])col-(?:sm|md|lg)-(\d+)/', $class, $match) === 1 => (int) $match[1],
            preg_match('/et_pb_column_(\d)_(\d)/', $class, $match) === 1, preg_match('/fusion_builder_column_(\d)_(\d)/', $class, $match) === 1 => 12 * $match[1] / $match[2],
            preg_match('/elementor-col-(\d+)/', $class, $match) === 1, preg_match('/(?:flex-basis|--width|(?<![\w-])width):\s*([\d.]+)%/', (string) $column->getAttribute('style'), $match) === 1 => 12 * $match[1] / 100,
            default => null,
        };

        return $parts === null || $parts < 1 || $parts > 12 ? null : (int) round($parts);
    }

    /** Boşluk, 1440 piksellik ekrandaki karşılığıyla. */
    private static function pixels(string $style, string $side): int
    {
        if (! preg_match("/(?:padding|margin)-$side:\s*(?:calc\(\s*100vw\s*\*\s*([\d.]+)\s*\)|([\d.]+)(px|%|vw|em|rem))/", $style, $match)) {
            return 0;
        }

        return (int) (($match[1] ?? '') !== '' ? 1440 * (float) $match[1] : (float) $match[2] * ['px' => 1, '%' => 12, 'vw' => 14.4, 'em' => 16, 'rem' => 16][$match[3]]);
    }

    /** Görselli, renkli veya bağlantılı kutu: <x-kart href resim renk>. */
    private static function card(Element $box): void
    {
        $link = $box->querySelector('a.box-link,a.full-link,a.et_pb_button') ?? ($box->querySelectorAll('a[href]')->length === 1 ? $box->querySelector('a[href]') : null);
        $layer = $box->querySelector('.parallaxImg-layer[data-img],.box-bg,[data-nectar-img-src]');
        $cover = $box->querySelector('.wp-block-cover__image-background');
        $image = self::image($box) ?? ($layer ? self::image($layer) : null) ?? $cover?->getAttribute('src');
        $name = trim((string) $link?->querySelector('.screen-reader-text')?->textContent);
        $cover?->remove();

        if ($link !== null && trim($link->textContent) === $name) {
            $link->remove();
        }

        if (trim($box->textContent) === '' && $name !== '') {
            $box->appendChild($box->ownerDocument->createElement('h3'))->textContent = $name;
        }

        self::swap($box, 'x-kart', array_filter([
            'href' => $link?->getAttribute('href'), 'resim' => $image, 'renk' => self::color($box) ?? ($layer ? self::color($layer) : null),
        ]));
    }

    private static function posts(Element $list): void
    {
        foreach (self::all($list, 'a[href]') as $link) {
            $item = $link->closest('article,li,.nectar-post-grid-item,.post,.elementor-post,.et_pb_post,.col');

            if ($link->isConnected && $item !== null && $item !== $list && $list->contains($item)) {
                $image = $item->querySelector('img');
                $name = trim($link->textContent);
                $image?->remove();
                trim($item->textContent) === $name && $name !== '' && $item->innerHTML = '<h3>'.e($name).'</h3>';
                self::swap($item, 'x-kart', array_filter(['href' => $link->getAttribute('href'), 'resim' => $image?->getAttribute('src')]));
            }
        }

        $list->querySelector('x-kart') === null || self::swap($list, 'x-yazilar', []);
    }

    private static function tabs(Element $nav, Element $body): void
    {
        foreach (self::all($nav, 'a[href^="#"],[aria-controls]') as $tab) {
            $id = (string) ($tab->getAttribute('aria-controls') ?: ltrim((string) $tab->getAttribute('href'), '#'));
            $panel = preg_match('/^[\w-]+$/', $id) ? $body->querySelector('[id="'.$id.'"]') : null;
            $panel && ! $panel->querySelector('details') && self::details($panel, trim($tab->textContent));
        }

        $nav->remove();
    }

    private static function details(Element $node, string $title, ?Element $head = null): void
    {
        $head?->remove();
        $details = self::swap($node, 'details', []);
        $summary = $details->ownerDocument->createElement('summary');
        $summary->textContent = $title;
        $details->insertBefore($summary, $details->firstChild);
    }

    /** Öğeyi, içindekileri koruyarak başka etikete çevirir. */
    private static function swap(Element $node, string $name, array $attributes): Element
    {
        $new = $node->ownerDocument->createElement($name);
        $class = trim((string) $node->getAttribute('class'));
        $class === '' || $name === 'details' || $new->setAttribute('data-sinif', $class);

        foreach ($attributes as $key => $value) {
            $new->setAttribute($key, (string) $value);
        }

        while ($node->firstChild) {
            $new->appendChild($node->firstChild);
        }

        $node->replaceWith($new);

        return $new;
    }

    /** @param list<Element> $outside bunların içindekiler sayılmaz */
    private static function first(Element $node, string $selector, array $outside = []): ?Element
    {
        $found = $node->querySelector($selector);

        return $found !== null && array_all($outside, fn (Element $column) => ! $column->contains($found)) ? $found : null;
    }

    /** @return list<Element> */
    private static function all(Element $node, string $selector): array
    {
        return array_values(iterator_to_array($node->querySelectorAll($selector)));
    }
}
