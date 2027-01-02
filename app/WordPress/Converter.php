<?php

namespace App\WordPress;

use App\Support\RichText;
use App\Support\VideoUrl;
use Dom\Element;
use Dom\HTMLDocument;
use Dom\Node;
use Dom\Text;
use Illuminate\Support\Str;

/**
 * WordPress yazısını sitenin bloklarına çevirir. Düz metin "Zengin metin" bloğunda toplanır; görsel,
 * galeri, tablo, alıntı, video, belge, form, sütun ve açılır satırlar kendi bloğuna gider. Gutenberg,
 * klasik düzenleyici ve sayfa oluşturucuların çıktısı aynı yoldan geçer.
 *
 * Üretilen blok: type, texts (çevrilen alanlar), plain (dilden bağımsız), medias, files, rows.
 */
class Converter
{
    private const INLINE = ['a', 'strong', 'b', 'em', 'i', 'span', 'u', 's', 'strike', 'small', 'sub', 'sup', 'code', 'abbr', 'mark', 'del', 'ins', 'label', 'time', 'cite', 'q', 'font', 'big', 'tt', 'kbd', 'var', 'samp', 'dfn', 'bdi', 'bdo', 'acronym', 'button'];

    private const SPECIAL = 'img,picture,iframe,embed,object,video,audio,table,figure,details,form,blockquote,x-galeri,x-form,x-ortam,x-son-haberler,x-yazilar,x-kart,x-dugme';

    private const BLOCK_LEVEL = self::SPECIAL.',p,div,section,ul,ol,h1,h2,h3,h4,h5,h6';

    /** Temizleyici 200.000 karakterden sonrasını keser; uzun metin birden çok bloğa bölünür. */
    private const PROSE = 60_000;

    /** "Bölüm zemini" ve "Üstteki bölüme yakın dursun" alanları olmayan bloklar. */
    public const PLAIN = ['latestnews', 'servicecards', 'calltoaction', 'newsletter', 'hero'];

    /** Art arda iki satırın arası bundan darsa aynı konunun devamı sayılır (piksel). */
    private const NEAR = 75;

    /** @var list<array<string, mixed>> */
    private array $blocks = [];

    /** Bir önceki satırın altındaki boşluk. */
    private int $below = 0;

    private string $prose = '';

    private string $inline = '';

    /** @param string $measure "Zengin metin" bloğunun yerleşimi */
    public function __construct(private readonly Library $library, private readonly string $measure = '') {}

    /** @return list<array<string, mixed>> */
    public function convert(string $content): array
    {
        $shortcodes = new Shortcodes($this->library->reusable(...));
        $html = $shortcodes->html($content);
        $document = HTMLDocument::createFromString('<!doctype html><meta charset=utf-8><body>'.$html, LIBXML_NOERROR);
        Layout::prepare($document->body);
        $blocks = $this->within($document->body);

        $blocks = array_map(self::settle(...), $blocks);

        if ($unknown = $shortcodes->unknown()) {
            $this->library->note(__('Karşılığı olmayan kısa kod: :names. İçindeki metin alındı.', ['names' => implode(', ', array_slice($unknown, 0, 10))]));
        }

        return $blocks;
    }

    /** @return list<array<string, mixed>> */
    private function within(Node $parent): array
    {
        $this->walk($parent);
        $this->flush();

        // Art arda gelen parçalar tek akıştır; büyük boşluk yalnızca satırlar ayrıldığında kalır.
        return array_map(fn (int $index, array $block) => $index === 0 || in_array($block['type'], self::PLAIN, true) ? $block
            : array_replace($block, ['plain' => $block['plain'] + ['attached' => true]]), array_keys($this->blocks), $this->blocks);
    }

    /** @return list<array<string, mixed>> */
    private function apart(Node $parent, string $measure = ''): array
    {
        return (new self($this->library, $measure))->within($parent);
    }

    private function walk(Node $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $node) {
            if ($node instanceof Text) {
                $this->text($node->data);
            } elseif ($node instanceof Element) {
                $this->element($node);
            }
        }

        $this->endParagraph();
    }

    /** Klasik düzenleyici paragrafları boş satırla ayırır, etiketini yazmaz. */
    private function text(string $text): void
    {
        foreach (preg_split('/\R[ \t]*(?:\R[ \t]*)+/u', $text) ?: [] as $index => $part) {
            $index > 0 && $this->endParagraph();
            $this->inline .= ($this->inline === '' ? ltrim(...) : strval(...))(nl2br(e($part), false));
        }
    }

    private function element(Element $node): void
    {
        $name = strtolower($node->localName);

        if ($name === 'br') {
            $this->inline .= '<br>';
        } elseif (in_array($name, self::INLINE, true)) {
            $this->inlineElement($node, $name);
        } elseif (in_array($name, ['script', 'style', 'noscript', 'template', 'svg', 'canvas', 'input', 'select', 'textarea', 'link', 'meta', 'title', 'head'], true)) {
            return;
        } else {
            $this->endParagraph();
            $this->block($node, $name);
            $this->endParagraph();
        }
    }

    private function inlineElement(Element $node, string $name): void
    {
        if ($node->querySelector(self::BLOCK_LEVEL) === null) {
            $this->inline .= $this->outer($node);

            return;
        }

        $image = $name === 'a' ? $node->querySelector('img') : null;

        if ($image !== null && trim($node->textContent) === '') {
            $this->endParagraph();
            $this->image($image, '', $node->getAttribute('href'));

            return;
        }

        $this->walk($node);
    }

    private function block(Element $node, string $name): void
    {
        $class = ' '.$node->getAttribute('class').' ';
        $has = fn (string $part) => str_contains($class, $part);

        match (true) {
            $name === 'p' => $this->paragraph($node),
            preg_match('/^h[1-6]$/', $name) === 1 => $this->heading($node, $name),
            $has('wp-block-gallery'), $has('blocks-gallery'), $has(' gallery '), $has('tiled-gallery') => $this->gallery($node),
            in_array($name, ['ul', 'ol'], true) => $this->list($node, $name),
            $name === 'img' => $this->image($node),
            $name === 'picture' => ($image = $node->querySelector('img')) ? $this->image($image) : null,
            $name === 'figure' => $this->figure($node),
            $name === 'blockquote' => $this->quote($node),
            $name === 'table' => $this->table($node, ''),
            $name === 'pre' => $this->add('<p>'.nl2br(e(trim($node->textContent)), false).'</p>'),
            $name === 'dt' => $this->add('<p><strong>'.$this->inner($node).'</strong></p>'),
            $name === 'details', $has('schema-faq-section'), $has('rank-math-list-item') => $this->accordion($node),
            in_array($name, ['iframe', 'embed', 'video', 'audio', 'x-ortam'], true) => $this->embed(
                $node->getAttribute('data-src') ?: $node->getAttribute('src') ?: $node->getAttribute('adres') ?: (string) $node->querySelector('source')?->getAttribute('src')),
            $name === 'x-galeri' => $this->pictures($node->getAttribute('tumu') ? $this->library->attached() : array_filter(array_map(intval(...), explode(',', (string) $node->getAttribute('no'))))),
            $name === 'x-form' => $this->form($node),
            $name === 'x-son-haberler' => $this->push(['type' => 'latestnews']),
            $name === 'x-yazilar' => $this->posts($node),
            $name === 'x-kart' => $this->card($node),
            $name === 'x-dugme' => $this->button($node),
            $name === 'form' && preg_match('/mc4wp|mailpoet|mailchimp|newsletter/i', $class.$node->getAttribute('id')) => $this->newsletter(),
            $name === 'form' => $this->library->note(__('Metnin içindeki form aktarılmadı; Formlar bölümünden ekleyin.')),
            $has('wp-block-file') => $this->file($node),
            $has('wp-block-media-text') => $this->mediaText($node, $has('has-media-on-the-right')),
            ($section = Layout::section($node)) !== null => $this->section($node, $section),
            default => $this->walk($node),
        };
    }

    /** Sayfa oluşturucunun satırı: zemini, yan yana sütunları ve satırlar arası boşluğu korunur. */
    private function section(Element $node, array $layout): void
    {
        $this->flush();
        $columns = [];

        foreach ($layout['columns'] as $column) {
            $centered = Layout::centered($column['node']);
            $alone = count($layout['columns']) === 1;
            $measure = $centered ? 'orta' : ($alone && $layout['built'] ? 'genis' : '');
            $inner = $column['node'] === $node ? $this->inside($node, $measure) : $this->apart($column['node'], $measure);
            $inner === [] || $columns[] = ['blocks' => $inner, 'centered' => $centered] + $column;
        }

        $image = $layout['image'] === null ? null : $this->library->image(0, $layout['image']);
        $blocks = match (count($columns)) {
            0 => [],
            1 => $this->alone($columns[0], $layout),
            default => $this->beside($columns, $layout['middle']),
        };

        if ($image !== null) {
            $blocks = ($banner = self::banner($blocks, $image)) ? [$banner] : [self::pictured($image, 'tam'), ...$blocks];
        }

        $ground = $layout['color'] ?? (count($columns) === 1 ? $columns[0]['color'] : null);
        $near = $this->below + $layout['top'] < self::NEAR;
        $this->below = $layout['bottom'];

        foreach ($blocks as $index => $block) {
            $styled = ! in_array($block['type'], self::PLAIN, true);
            $index > 0 || ! $styled || $block['plain']['attached'] = $near;

            if ($styled && $ground !== null && ! isset($block['plain']['ground'])) {
                $block['plain'] += $ground === 'tint' ? ['ground' => 'tint'] : ['ground' => 'custom', 'ground_color' => $ground];
            }

            $this->join($block);
        }
    }

    /** Öğenin kendi zemini okunmuştur; içindekiler yeniden bölüm sayılmadan çevrilir. */
    private function inside(Element $node, string $measure): array
    {
        $copy = $node->cloneNode(true);
        $copy->removeAttribute('style');
        $copy->removeAttribute('class');

        return $this->apart($copy, $measure);
    }

    /** Tek dolu sütun: yanındaki boş sütunlar içeriği daraltmak içindir. */
    private function alone(array $column, array $layout): array
    {
        $width = $column['width'] ?? 12;

        return array_map(function (array $block) use ($width, $layout) {
            if ($block['type'] === 'picture' && $block['plain']['width'] === 'genis') {
                $block['plain']['width'] = match (true) {
                    $width <= 4 => 'kucuk', $width <= 8 => 'orta', $layout['full'] => 'tam', default => 'genis'
                };
            }

            return $block;
        }, $column['blocks']);
    }

    /** Başlık, metin, görsel ve düğmeden oluşan sütunlar yan yana kalır; karmaşık olanlar alt alta dizilir. */
    private function beside(array $columns, bool $middle): array
    {
        $rows = array_map(fn (array $column) => self::cell($column['blocks']), $columns);

        if (in_array(null, $rows, true) || count($rows) > 24) {
            return array_merge(...array_column($columns, 'blocks'));
        }

        $widths = array_column($columns, 'width');
        $equal = count(array_unique($widths)) === 1 && ($widths[0] === null || $widths[0] * count($rows) >= 12 && $widths[0] * count($rows) <= 13);
        $looks = array_filter(array_column($rows, 'look'));
        $colors = array_filter(array_map(fn (array $row, array $column) => $row['color'] ?? $column['color'], $rows, $columns));
        $pictured = count(array_filter($rows, fn (array $row) => $row['medias'] !== []));
        $look = reset($looks) ?: ($colors ? 'kutu' : 'dogal');

        foreach ($rows as $index => $row) {
            unset($rows[$index]['look'], $rows[$index]['color']);
            $equal || $rows[$index]['plain']['width'] = (string) ($widths[$index] ?? '');
        }

        return [[
            'type' => 'columns', 'texts' => [], 'medias' => [], 'rows' => ['columns' => $rows],
            'plain' => ['look' => $look, 'centered' => array_all($columns, fn (array $column) => $column['centered']), 'middle' => $middle || count($rows) === 2 && $pictured === 1]
                + ($look === 'kutu' && $colors && reset($colors) !== 'tint' ? ['box_color' => reset($colors)] : []),
        ]];
    }

    /** Sütunun bloklarını tek hücreye indirir; sığmıyorsa null. */
    private static function cell(array $blocks): ?array
    {
        $cell = ['texts' => ['title' => '', 'text' => '', 'link_label' => '', 'link_url' => ''], 'plain' => [], 'medias' => [], 'look' => null, 'color' => null];

        if (count($blocks) === 1 && $blocks[0]['type'] === 'columns' && count($blocks[0]['rows']['columns']) === 1) {
            return $blocks[0]['rows']['columns'][0] + ['look' => $blocks[0]['plain']['look'], 'color' => $blocks[0]['plain']['box_color'] ?? null];
        }

        foreach ($blocks as $block) {
            if (isset($block['plain']['ground']) && count($blocks) > 1) {
                return null;
            }

            if ($block['type'] === 'richtext') {
                $cell['texts']['text'] .= $block['texts']['text'];
            } elseif ($block['type'] === 'picture' && $cell['medias'] === [] && ! isset($cell['plain']['video']) && ($block['texts']['title'] ?? '') === '') {
                $cell['medias'] = ['column_image' => $block['medias']['picture']];
                $cell['texts']['link_url'] = $cell['texts']['link_url'] ?: ($block['texts']['link_url'] ?? '');
            } elseif ($block['type'] === 'textimage' && $block['medias'] === [] && ($block['texts']['text'] ?? '') === '' && $cell['medias'] === [] && ! isset($cell['plain']['video'])) {
                $cell['plain']['video'] = $block['plain']['video'];
            } elseif ($block['type'] === 'buttons') {
                foreach ($block['rows']['buttons'] as $button) {
                    if ($cell['texts']['link_label'] === '') {
                        $cell['texts'] = $button['texts'] + $cell['texts'];
                    } else {
                        $cell['texts']['text'] .= '<p><a href="'.e($button['texts']['link_url']).'">'.e($button['texts']['link_label']).'</a></p>';
                    }
                }
            } else {
                return null;
            }

            $cell['color'] ??= ($block['plain']['ground'] ?? '') === 'custom' ? $block['plain']['ground_color'] : null;
        }

        [$cell['texts']['title'], $cell['texts']['text']] = self::split($cell['texts']['text'], 160, '3');

        return $cell;
    }

    /** Arka plan görselinin üstündeki kısa metin. */
    private static function banner(array $blocks, int $image): ?array
    {
        $cell = self::cell($blocks);

        if ($cell === null || $cell['medias'] !== [] || isset($cell['plain']['video'])) {
            return null;
        }

        [$title, $text] = $cell['texts']['title'] !== '' ? [$cell['texts']['title'], $cell['texts']['text']] : self::split($cell['texts']['text'], 160);
        $text = Export::plain((string) preg_replace('#</(p|li|h\d)>|<br>#', "$0\n", $text));

        return mb_strlen($text) > 600 || str_contains($cell['texts']['text'], '<a ') || $title.$text === '' ? null : self::pictured($image, 'tam', ['title' => $title, 'text' => $text] + $cell['texts']);
    }

    /** Tek başına kalan görselli kutu bir kart değil, üzerinde yazı olan görseldir. */
    private static function settle(array $block): array
    {
        $cards = $block['type'] === 'columns' && $block['plain']['look'] === 'kart' ? $block['rows']['columns'] : [];

        if (count($cards) !== 1 || ($cards[0]['medias'] ?? []) === []) {
            return $block;
        }

        $text = Export::plain((string) preg_replace('#</(p|li|h\d)>|<br>#', "$0\n", $cards[0]['texts']['text']));

        return mb_strlen($text) > 600 ? $block : ['texts' => ['text' => $text] + $cards[0]['texts'], 'type' => 'picture',
            'medias' => ['picture' => $cards[0]['medias']['column_image']], 'rows' => [], 'plain' => ['width' => 'genis'] + array_intersect_key($block['plain'], ['attached' => 1, 'ground' => 1, 'ground_color' => 1])];
    }

    /** @param array<string, string> $texts */
    private static function pictured(int $media, string $width, array $texts = [], string $alt = '', string $caption = ''): array
    {
        return ['type' => 'picture', 'texts' => $texts, 'plain' => ['width' => $width], 'rows' => [],
            'medias' => ['picture' => [['id' => $media, 'alt' => Str::limit($alt, 300, ''), 'caption' => Str::limit($caption, 300, '')]]]];
    }

    /** Aynı görünümdeki ardışık metinler ve aynı dizilimdeki satırlar tek blokta toplanır. */
    private function join(array $block): void
    {
        $last = array_key_last($this->blocks);
        $same = $last !== null && $this->blocks[$last]['type'] === $block['type'] && ($block['plain']['attached'] ?? false)
            && array_diff_key($this->blocks[$last]['plain'], ['attached' => 1]) == array_diff_key($block['plain'], ['attached' => 1]);

        if ($same && $block['type'] === 'richtext' && strlen($this->blocks[$last]['texts']['text']) < self::PROSE) {
            $this->blocks[$last]['texts']['text'] .= $block['texts']['text'];
        } elseif ($same && $block['type'] === 'columns' && count($this->blocks[$last]['rows']['columns']) + count($block['rows']['columns']) <= 24 && ($widths = self::widths($block)) !== null && self::widths($this->blocks[$last]) === $widths) {
            $this->blocks[$last]['rows']['columns'] = [...self::spread($this->blocks[$last]['rows']['columns']), ...self::spread($block['rows']['columns'])];
        } else {
            $this->push($block);
        }
    }

    /** Satırı dolduran genişlikler; aynı yerden bölünen satırlar tek blokta toplanabilir. */
    private static function widths(array $block): ?string
    {
        $line = [];

        foreach (self::spread($block['rows']['columns']) as $row) {
            $line[] = (int) ($row['plain']['width'] ?? 0);

            if (array_sum($line) >= 12) {
                return array_sum($line) === 12 ? implode('-', $line) : null;
            }
        }

        $count = count($block['rows']['columns']);

        return array_sum($line) > 0 ? null : 'esit-'.($count % 5 === 0 ? 5 : $count);
    }

    /** Eşit sütunların genişliği yazılır; yoksa satırlar birleşince sütun sayısıyla birlikte değişirdi. */
    private static function spread(array $rows): array
    {
        $count = count($rows);

        return in_array($count, [2, 3, 4, 6], true) && ! array_filter($rows, fn (array $row) => ($row['plain']['width'] ?? '') !== '')
            ? array_map(fn (array $row) => array_replace_recursive($row, ['plain' => ['width' => (string) intdiv(12, $count)]]), $rows) : $rows;
    }

    private function card(Element $node): void
    {
        $this->flush();
        $image = ($url = (string) $node->getAttribute('resim')) === '' ? null : $this->library->image(0, $url);
        $cell = self::cell($this->apart($node, Layout::centered($node) ? 'orta' : ''));

        if ($cell === null) {
            $this->walk($node);

            return;
        }

        $cell['texts']['title'] === '' && [$cell['texts']['title'], $cell['texts']['text']] = self::split($cell['texts']['text'], 160);
        $cell['texts']['link_url'] = $cell['texts']['link_url'] ?: (string) $this->library->link((string) $node->getAttribute('href'));
        $image === null || $cell['medias'] = ['column_image' => [['id' => $image, 'alt' => '', 'caption' => '']]];
        $color = Layout::hex((string) $node->getAttribute('renk'));

        if (implode('', $cell['texts']) === '' && $cell['medias'] === []) {
            return;
        }

        unset($cell['look'], $cell['color']);
        $this->push(['type' => 'columns', 'rows' => ['columns' => [$cell]],
            'plain' => ['look' => $image !== null ? 'kart' : ($color ? 'kutu' : 'dogal')] + ($color && $image === null ? ['box_color' => $color] : [])]);
    }

    private function button(Element $node): void
    {
        $url = $this->library->link(trim((string) $node->getAttribute('href')));
        $label = Str::squish($node->textContent);

        if ($url === null || mb_strlen($label) > 90) {
            $label === '' || $this->add($url === null ? '<p>'.e($label).'</p>' : '<p><a href="'.e($url).'">'.e($label).'</a></p>');

            return;
        }

        $this->row('buttons', 'buttons', 12, ['texts' => ['link_label' => $label, 'link_url' => $url]], $this->measure === 'orta' ? ['align' => 'orta'] : []);
    }

    /** Eski sitenin yazı listesi: haberlere gidiyorsa kendini güncelleyen "Son haberler" bloğu, değilse kartlar. */
    private function posts(Element $node): void
    {
        $this->flush();
        $cards = iterator_to_array($node->querySelectorAll('x-kart'));
        $news = count(array_filter($cards, fn (Element $card) => $this->library->isNews((string) $card->getAttribute('href'))));

        if ($news * 2 > count($cards)) {
            $this->push(['type' => 'latestnews', 'plain' => ['count' => max(3, min(12, count($cards)))]]);

            return;
        }

        $blocks = array_merge(...array_map(function (Element $card) {
            $part = new self($this->library);
            $part->card($card);

            return $part->blocks;
        }, $cards));

        foreach (array_chunk(array_merge(...array_map(fn (array $block) => $block['rows']['columns'] ?? [], $blocks)), 24) as $rows) {
            $this->push(['type' => 'columns', 'plain' => ['look' => ''], 'rows' => ['columns' => $rows]]);
        }
    }

    private function paragraph(Element $node): void
    {
        if ($node->querySelector(self::SPECIAL) !== null) {
            $this->walk($node);
        } else {
            $this->inline = $this->inner($node);
        }
    }

    /** Sayfanın h1'i başlığıdır; metinde iki düzey başlık vardır. */
    private function heading(Element $node, string $name): void
    {
        foreach (iterator_to_array($node->querySelectorAll('img')) as $image) {
            $this->image($image);
            $image->remove();
        }

        $tag = $name <= 'h2' ? 'h2' : 'h3';
        $text = trim($node->textContent);
        $link = $node->querySelector('a[href]');
        // Sayfa oluşturucularda paragraf da başlık etiketiyle büyütülür.
        $tag = mb_strlen($text) > 160 ? 'p' : $tag;
        $text === '' || $this->add("<$tag>".($link ? $this->inner($node) : e(Str::squish($text)))."</$tag>");
    }

    private function list(Element $node, string $name): void
    {
        $special = $node->querySelector(self::SPECIAL);
        $images = iterator_to_array($node->querySelectorAll('img'));

        if ($special !== null && trim($node->textContent) !== '' && $node->querySelector('table,iframe,video,blockquote,details,x-form') !== null) {
            $this->walk($node);

            return;
        }

        array_map(fn (Element $image) => $image->remove(), $images);
        trim($node->textContent) === '' || $this->add("<$name>".$this->inner($node)."</$name>");
        array_map($this->image(...), $images);
    }

    private function figure(Element $node): void
    {
        $caption = $node->querySelector('figcaption');
        $note = $caption ? trim($caption->textContent) : '';
        $caption?->remove();

        if ($table = $node->querySelector('table')) {
            $this->table($table, $note);

            return;
        }

        $images = iterator_to_array($node->querySelectorAll('img'));

        if (count($images) === 1 && $node->querySelector('iframe,video,audio,blockquote,p') === null) {
            $link = $node->querySelector('a[href]');
            // [caption] kısa kodunda açıklama görselin yanındaki düz metindir.
            $this->image($images[0], $note ?: trim($node->textContent), $link?->getAttribute('href') ?? '');

            return;
        }

        $this->walk($node);
        $note === '' || $this->add('<p>'.e($note).'</p>');
    }

    private function gallery(Element $node): void
    {
        foreach (iterator_to_array($node->querySelectorAll('img')) as $image) {
            $frame = $image->closest('figure.wp-block-image,li,dl,figure.gallery-item,.gallery-item');
            $caption = $frame?->querySelector('figcaption,.gallery-caption,.wp-caption-text');
            $this->image($image, trim((string) $caption?->textContent));
        }

        foreach ($node->childNodes as $child) {
            if ($child instanceof Element && strtolower($child->localName) === 'figcaption') {
                $this->add('<p>'.$this->inner($child).'</p>');
            }
        }
    }

    private function image(Element $node, string $caption = '', ?string $link = ''): void
    {
        $class = (string) $node->getAttribute('class');
        $url = $node->getAttribute('data-src') ?: $node->getAttribute('data-lazy-src') ?: (string) $node->getAttribute('src');
        $alt = trim((string) $node->getAttribute('alt'));

        if (preg_match('/wp-smiley|emoji/', $class) || str_contains($url, '//s.w.org/')) {
            $this->inline .= e($alt);

            return;
        }

        // Sayaç ve boşluk görselleri.
        if (in_array($node->getAttribute('width'), ['0', '1'], true) || str_starts_with($url, 'data:')) {
            return;
        }

        $id = preg_match('/wp-image-(\d+)/', $class, $match) ? (int) $match[1] : (int) $node->getAttribute('data-id');
        $media = $this->library->image($id, $url);
        // Büyük hâline giden bağlantının yerini galerinin büyük görünümü tutar.
        $target = (string) $link === '' || preg_match('/\.(jpe?g|png|gif|webp|avif|bmp|svg)([?#]|$)|attachment_id=|^#|^javascript:/i', (string) $link) ? null : $this->library->link((string) $link);

        if ($media !== null) {
            $frame = $class.' '.$node->closest('figure')?->getAttribute('class');
            $shown = min((int) $node->getAttribute('width') ?: 9999, $this->library->width($media));
            $width = match (true) {
                str_contains($frame, 'alignfull') => 'tam',
                $shown <= 420, preg_match('/size-(thumbnail|medium)(?![\w-])/', $frame) === 1 => 'kucuk',
                $shown <= 800 => 'orta',
                default => 'genis',
            };
            $this->picture($media, $alt, $caption, $target, $width);

            return;
        }

        if ($alt !== '' || $caption !== '') {
            $this->add('<p>'.e($caption ?: $alt).'</p>');
        }

        if ($target !== null) {
            $this->add('<p><a href="'.e($target).'">'.e($caption ?: $alt ?: preg_replace('#^(https?:)?//(www\.)?|/$#', '', (string) $link)).'</a></p>');
        }
    }

    /** @param iterable<int> $ids eski sitedeki numaralar */
    private function pictures(iterable $ids): void
    {
        foreach ($ids as $id) {
            ($media = $this->library->image($id, '')) === null || $this->picture($media);
        }
    }

    /** Tek görsel kendi genişliğinde durur; art arda gelenler galeride toplanır, bağlantılı görsel ayrı kalır. */
    private function picture(int $media, string $alt = '', string $caption = '', ?string $link = null, string $width = 'genis'): void
    {
        $this->endParagraph();
        $this->flush();
        $last = array_key_last($this->blocks);
        $before = $last === null ? null : $this->blocks[$last];
        $picture = ['id' => $media, 'alt' => Str::limit($alt, 300, ''), 'caption' => Str::limit($caption, 300, '')];

        if ($link !== null || ! in_array($before['type'] ?? null, ['picture', 'gallery'], true) || ! empty($before['texts']) || isset($before['plain']['ground'])) {
            $this->beforeLinked($media, $alt, $caption, $link) || $this->push(self::pictured($media, $width, $link === null ? [] : ['link_url' => $link], $alt, $caption));

            return;
        }

        $pictures = [...$before['medias']['gallery'] ?? $before['medias']['picture'], $picture];

        if (count($pictures) > 60) {
            $this->push(self::pictured($media, $width, [], $alt, $caption));

            return;
        }

        $this->blocks[$last] = ['type' => 'gallery', 'medias' => ['gallery' => $pictures], 'texts' => [], 'rows' => [],
            'plain' => ['layout' => 'oranli', 'captions' => array_any($pictures, fn (array $picture) => $picture['caption'] !== '')]];
    }

    /** Art arda gelen bağlantılı görseller (destekçi logoları, kişiler) yan yana dizilir; her biri kendi adresine gider. */
    private function beforeLinked(int $media, string $alt, string $caption, ?string $link): bool
    {
        $last = array_key_last($this->blocks);
        $before = $last === null ? null : $this->blocks[$last];
        $cell = fn (array $pictures, string $url) => ['texts' => ['title' => '', 'text' => '', 'link_label' => '', 'link_url' => $url], 'plain' => [], 'medias' => ['column_image' => $pictures]];
        $linked = fn (array $row) => $row['medias'] !== [] && $row['texts']['link_url'] !== '' && $row['texts']['title'].$row['texts']['text'] === '';

        if ($link === null || $before === null || isset($before['plain']['ground'])) {
            return false;
        }

        $rows = match (true) {
            $before['type'] === 'picture' && array_keys(array_filter($before['texts'])) === ['link_url'] => [$cell($before['medias']['picture'], $before['texts']['link_url'])],
            $before['type'] === 'columns' && $before['plain'] === ['look' => 'dogal', 'centered' => true] && array_all($before['rows']['columns'], $linked) && count($before['rows']['columns']) < 24 => $before['rows']['columns'],
            default => [],
        };

        if ($rows === []) {
            return false;
        }

        $this->blocks[$last] = ['type' => 'columns', 'texts' => [], 'medias' => [], 'plain' => ['look' => 'dogal', 'centered' => true],
            'rows' => ['columns' => [...$rows, $cell(self::pictured($media, 'genis', [], $alt, $caption)['medias']['picture'], $link)]]];

        return true;
    }

    private function quote(Element $node): void
    {
        // Eski temalar ara başlığı çizgili göstermek için alıntı içine yazar.
        $titled = $node->querySelector('h1,h2,h3,h4,h5,h6') !== null && mb_strlen(trim($node->textContent)) <= 160;

        if ($titled || $node->querySelector(self::SPECIAL) !== null) {
            $this->walk($node);

            return;
        }

        $cite = $node->querySelector('cite,footer');
        $name = trim((string) $cite?->textContent);
        $cite?->remove();
        $paragraphs = iterator_to_array($node->querySelectorAll('p,li,h2,h3,h4'));
        $text = trim(implode("\n", array_filter(array_map(fn (Element $part) => trim($part->textContent), $paragraphs))) ?: trim($node->textContent));

        if ($text === '' && $name === '') {
            return;
        }

        // Alıntı bloğu kısa sözler içindir; uzunu kesmek yerine metinde bırakılır.
        if (mb_strlen($text) > 500 || mb_strlen($name) > 90 || str_contains($node->innerHTML, '<a ')) {
            $this->walk($node);
            $name === '' || $this->add('<p>'.e($name).'</p>');

            return;
        }

        $this->row('quote', 'quotes', 6, ['texts' => ['text' => $text], 'plain' => ['name' => ltrim($name, '—–- ')]]);
    }

    private function accordion(Element $node): void
    {
        $title = $node->querySelector('summary,.schema-faq-question,.rank-math-question');
        $text = trim((string) $title?->textContent);
        $title?->remove();
        $blocks = $this->apart($node);
        $simple = $text !== '' && mb_strlen($text) <= 200 && count($blocks) === 1 && $blocks[0]['type'] === 'richtext';

        if ($simple) {
            $this->row('accordion', 'rows', 40, ['texts' => ['title' => $text, 'text' => $blocks[0]['texts']['text']]]);

            return;
        }

        $text === '' || $this->add('<h3>'.e($text).'</h3>');
        $this->append($blocks);
    }

    private function table(Element $node, string $note): void
    {
        $rows = array_filter(iterator_to_array($node->querySelectorAll('tr')), fn (Element $row) => $row->closest('table') === $node);
        $cells = array_map(fn (Element $row) => array_values(array_filter(iterator_to_array($row->childNodes), fn (Node $cell) => $cell instanceof Element && in_array(strtolower($cell->localName), ['td', 'th'], true))), array_values($rows));
        $widest = $cells === [] ? 0 : max(array_map(count(...), $cells));

        // Yerleşim için kullanılmış tablo: hücreler sırayla metne döner.
        if ($widest < 2 || $node->querySelector('table,iframe,video,form,x-form,x-galeri') !== null) {
            foreach (array_merge(...$cells) as $cell) {
                $this->walk($cell);
            }

            return;
        }

        $images = [];
        $html = '';

        foreach ($cells as $row) {
            $html .= '<tr>';

            foreach ($row as $cell) {
                foreach (iterator_to_array($cell->querySelectorAll('img')) as $image) {
                    $images[] = $image;
                    $image->remove();
                }

                $spans = implode('', array_map(fn (string $name) => (int) $cell->getAttribute($name) > 1 ? " $name=\"".(int) $cell->getAttribute($name).'"' : '', ['colspan', 'rowspan']));
                $html .= "<td$spans>".$this->inner($cell).'</td>';
            }

            $html .= '</tr>';
        }

        $isHead = fn (array $row) => $row !== [] && array_all($row, fn (Element $cell) => strtolower($cell->localName) === 'th');
        $title = trim((string) $node->querySelector('caption')?->textContent);
        $this->flush();
        $this->push([
            'type' => 'table',
            'texts' => ['title' => Str::limit($title, 120, ''), 'table' => self::clean("<table><tbody>$html</tbody></table>", tables: true), 'note' => Str::limit($note, 300, '')],
            'plain' => ['column_headers' => $isHead($cells[0]), 'row_headers' => count($cells) > 1 && array_all(array_slice($cells, 1), fn (array $row) => $row !== [] && strtolower($row[0]->localName) === 'th')],
        ]);
        array_map($this->image(...), $images);
    }

    private function embed(?string $url): void
    {
        $url = trim((string) $url);
        $url = str_starts_with($url, '//') ? 'https:'.$url : $url;
        $video = VideoUrl::id(preg_replace(['#^http://#', '#youtube-nocookie\.com#'], ['https://', 'youtube.com'], $url));

        if ($video !== null) {
            $this->flush();
            $this->push(['type' => 'textimage', 'plain' => ['video' => 'https://www.youtube.com/watch?v='.$video, 'side' => 'right']]);
        } elseif (preg_match('/\.(mp4|webm|mov|m4v|mp3|m4a|ogg|wav)([?#]|$)/i', $url)) {
            $this->library->note(__('Video veya ses dosyası aktarılmadı: :url', ['url' => Str::limit($url, 300)]));
        } elseif (preg_match('#^https?://([^/]+)#i', $url, $match)) {
            [$url, $name] = self::page($url, (string) preg_replace('/^(www|player|open)\./', '', $match[1]));
            $this->add('<p><a href="'.e($url).'">'.e($name).'</a></p>');
            $this->library->note(__('Gömülü içerik bağlantıya çevrildi: :url', ['url' => Str::limit($url, 300)]));
        }
    }

    /** Gömme adresi tek başına açılmaz; aynı içeriğin sayfası açılır. @return array{string, string} adres, ad */
    private static function page(string $url, string $name): array
    {
        if (preg_match('#google\.[a-z.]+/maps/embed#', $url)) {
            $place = preg_match('/!1s0x[^!]*!2s([^!]+)/', $url, $match) ? urldecode($match[1]) : '';

            return $place === '' ? [$url, 'Google Maps'] : ['https://www.google.com/maps/search/?api=1&query='.rawurlencode($place), "$place (Google Maps)"];
        }

        return str_contains($url, 'spotify.com/embed') ? [(string) preg_replace('/\?.*$/', '', str_replace('/embed/', '/', $url)), 'Spotify'] : [$url, $name];
    }

    private function form(Element $node): void
    {
        // Bülten kaydı ayrı bir bloktur; servisi panelden bağlanınca görünür.
        if (str_starts_with((string) $node->getAttribute('tur'), 'mc4wp')) {
            $this->newsletter();

            return;
        }

        $form = $this->library->form((string) $node->getAttribute('tur'), (string) $node->getAttribute('no'), (string) $node->getAttribute('ad'));

        if ($form === null) {
            $this->library->note(__('Form aktarılamadı (:kind); Formlar bölümünde kurup sayfaya ekleyin.', ['kind' => $node->getAttribute('tur')]));

            return;
        }

        $this->flush();
        $this->push(['type' => 'form', 'plain' => ['form' => (string) $form]]);
    }

    private function newsletter(): void
    {
        $this->flush();
        $this->push(['type' => 'newsletter']);
        $this->library->note(__('Bülten kaydı, Entegrasyonlar bölümünden servis bağlanınca görünür.'));
    }

    private function file(Element $node): void
    {
        $link = $node->querySelector('a[href]');
        $file = $link ? $this->library->document((string) $link->getAttribute('href')) : null;

        if ($file === null) {
            $this->walk($node);

            return;
        }

        $this->row('documents', 'documents', 60, ['texts' => ['title' => Str::limit(trim($link->textContent) ?: __('Belge'), 160, '')], 'files' => ['document' => $file]]);
    }

    private function mediaText(Element $node, bool $right): void
    {
        $image = $node->querySelector('.wp-block-media-text__media img');
        $body = $node->querySelector('.wp-block-media-text__content');
        $blocks = $body ? $this->apart($body) : [];
        $media = $image && ($blocks === [] || count($blocks) === 1 && $blocks[0]['type'] === 'richtext')
            ? $this->library->image(preg_match('/wp-image-(\d+)/', (string) $image->getAttribute('class'), $match) ? (int) $match[1] : 0, (string) $image->getAttribute('src')) : null;

        if ($media === null || $blocks === []) {
            $this->walk($node);

            return;
        }

        [$title, $text] = self::split($blocks[0]['texts']['text'], 120);
        $this->flush();
        $this->push(['type' => 'textimage', 'texts' => ['title' => $title, 'text' => $text], 'plain' => ['side' => $right ? 'right' : 'left'],
            'medias' => ['text_image' => [['id' => $media, 'alt' => trim((string) $image->getAttribute('alt')), 'caption' => '']]]]);
    }

    /** Metnin başındaki başlığı ayırır. @return array{string, string} */
    private static function split(string $html, int $limit, string $levels = '23'): array
    {
        if (preg_match('#^\s*<h(['.$levels.'])>(?<title>.*?)</h\1>(?<rest>.*)$#s', $html, $match) && mb_strlen($title = Export::plain($match['title'])) <= $limit && ! str_contains($match['title'], '<a ')) {
            return [$title, trim($match['rest'])];
        }

        return ['', $html];
    }

    /** Art arda gelen alıntılar, açılır satırlar ve belgeler tek blokta toplanır. */
    private function row(string $type, string $name, int $limit, array $row, array $plain = []): void
    {
        $this->endParagraph();
        $this->flush();
        $last = array_key_last($this->blocks);

        if ($last !== null && $this->blocks[$last]['type'] === $type && count($this->blocks[$last]['rows'][$name]) < $limit) {
            $this->blocks[$last]['rows'][$name][] = $row;
        } else {
            $this->push(['type' => $type, 'plain' => $plain, 'rows' => [$name => [$row]]]);
        }
    }

    private function append(array $blocks): void
    {
        foreach ($blocks as $block) {
            if ($block['type'] === 'richtext') {
                $this->add($block['texts']['text']);
            } else {
                $this->flush();
                $this->push($block);
            }
        }
    }

    private function push(array $block): void
    {
        $this->blocks[] = $block + ['texts' => [], 'plain' => [], 'medias' => [], 'rows' => []];
    }

    private function add(string $html): void
    {
        $this->endParagraph();
        $this->prose .= $html;
        strlen($this->prose) > self::PROSE && $this->flush();
    }

    private function endParagraph(): void
    {
        $html = trim((string) preg_replace('#^(\s|<br>|&nbsp;|\x{00A0})+|(\s|<br>|&nbsp;|\x{00A0})+$#u', '', $this->inline));
        $this->inline = '';
        $text = trim(html_entity_decode(strip_tags($html)));

        // Tek başına duran adres: WordPress onu oynatıcıya çevirir.
        if (preg_match('#^https?://\S+$#', $text) && ! str_contains($html, '<a ')) {
            $this->embed($text);
        } elseif ($text !== '') {
            $this->add("<p>$html</p>");
        }
    }

    private function flush(): void
    {
        $text = self::clean($this->prose);
        $this->prose = '';
        $text === '' || $this->push(['type' => 'richtext', 'texts' => ['text' => $text], 'plain' => $this->measure === '' ? [] : ['measure' => $this->measure]]);
    }

    /** Sitenin gösterirken uyguladığı temizlik; hedefi kalmayan bağlantının yalnızca metni kalır. */
    private static function clean(string $html, bool $tables = false): string
    {
        return (string) preg_replace('#<a>(.*?)</a>#s', '$1', (string) RichText::render($html, $tables));
    }

    private function outer(Element $node): string
    {
        $this->rewrite($node);

        return (string) $node->ownerDocument->saveHtml($node);
    }

    private function inner(Element $node): string
    {
        $this->rewrite($node);

        return trim((string) $node->innerHTML);
    }

    /** Eski siteye giden bağlantılar yeni adrese çevrilir; sayfa içi bağlantının hedefi kalmadığı için yalnızca metni kalır. */
    private function rewrite(Element $node): void
    {
        $links = strtolower($node->localName) === 'a' ? [$node] : iterator_to_array($node->querySelectorAll('a'));

        foreach ($links as $link) {
            $url = $link->hasAttribute('data-aktarildi') ? null : $this->library->link(trim((string) $link->getAttribute('href')));

            if (! $link->hasAttribute('data-aktarildi')) {
                $url === null ? $link->removeAttribute('href') : $link->setAttribute('href', $url);
                $link->setAttribute('data-aktarildi', '1');
            }
        }
    }
}
