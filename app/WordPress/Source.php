<?php

namespace App\WordPress;

use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\File;

/** Yazının eski sitede göründüğü hâli. Sayfa oluşturucunun satır, sütun ve renkleri dışa aktarım dosyasında eksiktir. */
class Source
{
    /** REST kapalıysa içerik, sayfanın kendisinden bu kapların ilkiyle alınır. */
    private const BODIES = ['[data-elementor-type^="wp-p"]', '#et-boc .et-l--post', '#et-boc', '.entry-content', '.post-content', '.page-content', '.wp-block-post-content', '.main-content > .row', '.main-content'];

    /** Sayfa oluşturucuların yazıya özel ürettiği stil dosyaları; temanın dosyaları okunmaz. */
    private const SHEETS = '#/wp-content/(uploads|et-cache|cache)/[^?]*\.css#';

    private const SHEET_COUNT = 8;

    public function __construct(private readonly Fetcher $fetcher) {}

    /** @return string|null site yanıt vermiyor, yazı yayında değil veya parolalıysa null */
    public function html(WordPressImport $import, WordPressRecord $record): ?string
    {
        if (! preg_match('/^wp:(\d+)$/', $record->source, $id) || ! preg_match('/^[a-z0-9_-]+$/i', $record->type) || ($import->info['ulasilamiyor'] ?? false)) {
            return null;
        }

        $type = ['page' => 'pages', 'post' => 'posts'][$record->type] ?? $record->type;
        $content = json_decode((string) $this->get("$import->site/wp-json/wp/v2/$type/$id[1]?_fields=content"), true)['content'] ?? null;

        if (is_array($content) && ($content['protected'] ?? false)) {
            return null;
        }

        $html = is_string($content['rendered'] ?? null) ? trim($content['rendered']) : '';
        $page = $this->page($record, (int) $id[1]);
        $html = $html === '' && $page !== null ? self::body($page) : $html;

        if ($html === '') {
            return null;
        }

        if ($page === null) {
            return $html;
        }

        $css = $this->css($page, (string) $record->link);

        // Başlık bandını tema basar; içerikte yer almaz.
        return ($record->type === 'page' ? Layout::header(Stylesheet::apply($page->body->innerHTML, $css), $html) : '').Stylesheet::apply($html, $css);
    }

    private function get(string $url): ?string
    {
        $file = tempnam(sys_get_temp_dir(), 'wp-') ?: throw new ImportFailed(__('Geçici dosya açılamadı.'));

        try {
            $this->fetcher->download($url, $file);

            return (string) file_get_contents($file);
        } catch (ImportFailed) {
            return null;
        } finally {
            File::delete($file);
        }
    }

    /** Yazının herkese açık sayfası. Başka sayfaya yönlenen veya parola isteyen adres sayılmaz. */
    private function page(WordPressRecord $record, int $id): ?HTMLDocument
    {
        $html = $record->link ? (string) $this->get($record->link) : '';

        if (trim($html) === '') {
            return null;
        }

        $document = HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $class = (string) $document->body?->getAttribute('class');

        return preg_match("/(?<![\\w-])(page-id|postid)-$id(?![\\w-])/", $class) && $document->querySelector('form.post-password-form') === null ? $document : null;
    }

    private static function body(HTMLDocument $page): string
    {
        foreach (self::BODIES as $selector) {
            $node = $page->querySelector($selector);

            if ($node !== null && trim($node->innerHTML) !== '') {
                return $page->saveHtml($node);
            }
        }

        return '';
    }

    private function css(HTMLDocument $page, string $address): string
    {
        $css = '';
        $read = [];

        // Divi ve hız eklentileri dosyayı önce "preload" diye bağlar, sonra betikle açar.
        foreach ($page->querySelectorAll('style, link[rel="stylesheet"], link[as="style"]') as $node) {
            $href = self::absolute((string) $node->getAttribute('href'), $address);

            if ($node->localName === 'style') {
                $css .= $node->textContent."\n";
            } elseif (preg_match(self::SHEETS, $href) && ! isset($read[$href]) && count($read) < self::SHEET_COUNT) {
                $read[$href] = true;
                $css .= $this->get($href)."\n";
            }
        }

        return $css;
    }

    private static function absolute(string $href, string $address): string
    {
        $parts = parse_url($address) + ['scheme' => 'https', 'host' => ''];

        return match (true) {
            str_starts_with($href, '//') => "$parts[scheme]:$href",
            str_starts_with($href, '/') => "$parts[scheme]://$parts[host]$href",
            default => $href,
        };
    }
}
