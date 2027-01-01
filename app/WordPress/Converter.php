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

    private const SPECIAL = 'img,picture,iframe,embed,object,video,audio,table,figure,details,form,blockquote,x-galeri,x-form,x-ortam,x-son-haberler';

    private const BLOCK_LEVEL = self::SPECIAL.',p,div,section,ul,ol,h1,h2,h3,h4,h5,h6';

    /** Temizleyici 200.000 karakterden sonrasını keser; uzun metin birden çok bloğa bölünür. */
    private const PROSE = 60_000;

    /** @var list<array<string, mixed>> */
    private array $blocks = [];

    private string $prose = '';

    private string $inline = '';

    public function __construct(private readonly Library $library) {}

    /** @return list<array<string, mixed>> */
    public function convert(string $content): array
    {
        $shortcodes = new Shortcodes($this->library->reusable(...));
        $html = $shortcodes->html($content);
        $document = HTMLDocument::createFromString('<!doctype html><meta charset=utf-8><body>'.$html, LIBXML_NOERROR);
        $blocks = $this->within($document->body);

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

        return $this->blocks;
    }

    /** @return list<array<string, mixed>> */
    private function apart(Node $parent): array
    {
        return (new self($this->library))->within($parent);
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
            $name === 'form' => $this->library->note(__('Metnin içindeki form aktarılmadı; Formlar bölümünden ekleyin.')),
            $has('wp-block-file') => $this->file($node),
            $has('wp-block-media-text') => $this->mediaText($node, $has('has-media-on-the-right')),
            $has('wp-block-columns') => $this->columns($node),
            default => $this->walk($node),
        };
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
        $text === '' || $this->add("<$tag>".($link ? $this->inner($node) : e($text))."</$tag>");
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

        if ($media !== null) {
            $this->picture($media, $alt, $caption);
        } elseif ($alt !== '' || $caption !== '') {
            $this->add('<p>'.e($caption ?: $alt).'</p>');
        }

        // Büyük hâline giden bağlantının yerini galerinin büyük görünümü tutar.
        if ((string) $link !== '' && ! preg_match('/\.(jpe?g|png|gif|webp|avif|bmp|svg)([?#]|$)|attachment_id=|^#|^javascript:/i', (string) $link)
            && $this->library->link((string) $link) !== null) {
            $this->add('<p><a href="'.e($this->library->link((string) $link)).'">'.e($caption ?: $alt ?: preg_replace('#^(https?:)?//(www\.)?|/$#', '', (string) $link)).'</a></p>');
        }
    }

    /** @param iterable<int> $ids eski sitedeki numaralar */
    private function pictures(iterable $ids): void
    {
        foreach ($ids as $id) {
            ($media = $this->library->image($id, '')) === null || $this->picture($media);
        }
    }

    /** Art arda gelen görseller tek galeride toplanır. */
    private function picture(int $media, string $alt = '', string $caption = ''): void
    {
        $this->endParagraph();
        $this->flush();
        $last = array_key_last($this->blocks);

        if ($last === null || $this->blocks[$last]['type'] !== 'gallery' || count($this->blocks[$last]['medias']['gallery']) >= 60) {
            $this->push(['type' => 'gallery', 'plain' => ['layout' => 'oranli', 'captions' => false], 'medias' => ['gallery' => []]]);
            $last = array_key_last($this->blocks);
        }

        $this->blocks[$last]['medias']['gallery'][] = ['id' => $media, 'alt' => Str::limit($alt, 300, ''), 'caption' => Str::limit($caption, 300, '')];
        $this->blocks[$last]['plain']['captions'] = $this->blocks[$last]['plain']['captions'] || $caption !== '';
    }

    private function quote(Element $node): void
    {
        if ($node->querySelector(self::SPECIAL) !== null) {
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
            $this->add('<p><a href="'.e($url).'">'.e(preg_replace('/^(www|player)\./', '', $match[1])).'</a></p>');
            $this->library->note(__('Gömülü içerik bağlantıya çevrildi: :url', ['url' => Str::limit($url, 300)]));
        }
    }

    private function form(Element $node): void
    {
        $form = $this->library->form((string) $node->getAttribute('tur'), (string) $node->getAttribute('no'), (string) $node->getAttribute('ad'));

        if ($form === null) {
            $this->library->note(__('Form aktarılamadı (:kind); Formlar bölümünde kurup sayfaya ekleyin.', ['kind' => $node->getAttribute('tur')]));

            return;
        }

        $this->flush();
        $this->push(['type' => 'form', 'plain' => ['form' => (string) $form]]);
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

    /** Başlık, metin ve tek görselden oluşan sütunlar yan yana kalır; karmaşık olanlar alt alta dizilir. */
    private function columns(Element $node): void
    {
        $columns = array_values(array_filter(array_map(
            fn (Node $child) => $child instanceof Element && trim((string) $child->innerHTML) !== '' ? $this->apart($child) : [],
            iterator_to_array($node->childNodes),
        )));
        $rows = [];

        foreach ($columns as $blocks) {
            $texts = array_values(array_filter($blocks, fn (array $block) => $block['type'] === 'richtext'));
            $pictures = array_merge(...array_map(fn (array $block) => $block['medias']['gallery'] ?? [], $blocks));

            if (count($texts) !== 1 || count($pictures) > 1 || count($blocks) !== 1 + count($pictures)) {
                $rows = [];
                break;
            }

            [$title, $text] = self::split($texts[0]['texts']['text'], 90);
            $rows[] = ['texts' => ['title' => $title, 'text' => $text]] + ($pictures ? ['medias' => ['column_image' => $pictures]] : []);
        }

        $this->flush();

        if (count($rows) >= 2 && count($rows) <= 4) {
            $this->push(['type' => 'columns', 'rows' => ['columns' => $rows]]);
        } else {
            $this->append(array_merge(...$columns));
        }
    }

    /** Metnin başındaki başlığı ayırır. @return array{string, string} */
    private static function split(string $html, int $limit): array
    {
        if (preg_match('#^\s*<h[23]>(.*?)</h[23]>(.*)$#s', $html, $match) && mb_strlen($title = Export::plain($match[1])) <= $limit) {
            return [$title, trim($match[2])];
        }

        return ['', $html];
    }

    /** Art arda gelen alıntılar, açılır satırlar ve belgeler tek blokta toplanır. */
    private function row(string $type, string $name, int $limit, array $row): void
    {
        $this->endParagraph();
        $this->flush();
        $last = array_key_last($this->blocks);

        if ($last !== null && $this->blocks[$last]['type'] === $type && count($this->blocks[$last]['rows'][$name]) < $limit) {
            $this->blocks[$last]['rows'][$name][] = $row;
        } else {
            $this->push(['type' => $type, 'rows' => [$name => [$row]]]);
        }
    }

    private function append(array $blocks): void
    {
        foreach ($blocks as $block) {
            if ($block['type'] === 'richtext') {
                $this->add($block['texts']['text']);
            } elseif ($block['type'] === 'gallery') {
                array_map(fn (array $media) => $this->picture($media['id'], $media['alt'], $media['caption']), $block['medias']['gallery']);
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
        $text === '' || $this->push(['type' => 'richtext', 'texts' => ['text' => $text]]);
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
