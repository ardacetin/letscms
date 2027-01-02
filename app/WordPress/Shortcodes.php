<?php

namespace App\WordPress;

use App\Support\VideoUrl;
use Closure;

/**
 * Kısa kodları ve Gutenberg açıklamalarını, Converter'ın tanıdığı HTML'e çevirir. Sayfa
 * oluşturucuların (WPBakery, Divi ve benzerleri) kısa kodlarında içerik hep benzer adlı
 * niteliklerdedir; bu yüzden eklenti eklenti değil, nitelik adına göre okunur.
 */
class Shortcodes
{
    private const PATTERN = '/(?<!\[)\[(\/?)([a-zA-Z][\w-]*)((?:\s+(?:"[^"]*"|\'[^\']*\'|[^\[\]"\'])*)?)\/?\](?!\])/u';

    private const FORMS = ['contact-form-7', 'contact-form', 'wpforms', 'gravityform', 'ninja_form', 'formidable', 'fluentform', 'forminator_form', 'mc4wp_form'];

    /** @var array<string, true> */
    private array $unknown = [];

    /** @param Closure(int): string $reusable yeniden kullanılabilir bloğun içeriği */
    public function __construct(private readonly Closure $reusable) {}

    public function html(string $content): string
    {
        for ($depth = 0; $depth < 5 && str_contains($content, 'wp:block '); $depth++) {
            $content = (string) preg_replace_callback('/<!--\s+wp:block\s+(\{.*?\})\s+\/-->/s', fn (array $match) => ($this->reusable)((int) (json_decode($match[1], true)['ref'] ?? 0)), $content);
        }

        $content = (string) preg_replace([
            '/<!--\s+wp:query\b.*?<!--\s+\/wp:query\s+-->/s', '/<!--\s+wp:latest-posts\b.*?-->/s',
            '/\[vc_raw_(html|js)[^\]]*\].*?\[\/vc_raw_\1\]/s',
        ], ['<x-son-haberler></x-son-haberler>', '<x-son-haberler></x-son-haberler>', ''], $content);
        $content = (string) preg_replace_callback('/<!--\s+wp:(wpforms\/form-selector|gravityforms\/form|ninja-forms\/form)\s+(\{.*?\})\s+\/?-->/s', function (array $match) {
            $attributes = json_decode($match[2], true) ?: [];

            return self::tag('x-form', ['tur' => strtok($match[1], '/'), 'no' => (string) ($attributes['formId'] ?? $attributes['formID'] ?? '')]);
        }, $content);
        $closed = preg_match_all('/\[\/([a-zA-Z][\w-]*)\]/', $content, $found) ? array_flip($found[1]) : [];

        return str_replace(['[[', ']]'], ['[', ']'], (string) preg_replace_callback(self::PATTERN, fn (array $match) => $this->replace($match, $closed), $content));
    }

    /** @return list<string> karşılığı olmayan, yalnızca içindeki metin alınan kısa kodlar */
    public function unknown(): array
    {
        return array_keys($this->unknown);
    }

    private function replace(array $match, array $closed): string
    {
        [$all, $closing, $name, $text] = $match;
        $name = strtolower($name);
        $attributes = self::attributes($text);
        $toggle = preg_match('/(toggle|accordion_item|accordion-item|tta_section|spoiler|faq_item)$/', $name) === 1;

        // Köşeli ayraç içinde yazılmış sıradan metin kısa kod değildir.
        if ($closing === '' && $attributes === [] && ! isset($closed[$match[2]]) && ! preg_match('/^(gallery|playlist)$|[_-]/', $name)) {
            return $all;
        }

        $layout = preg_match('/(^|_)(row|row_inner|column|column_inner|section)$/', $name, $part) === 1 && isset($closed[$match[2]]) ? $part[2] : '';

        if ($closing !== '') {
            return match (true) {
                $layout !== '' => "\n\n</div>\n\n",
                $name === 'caption', $name === 'wp_caption' => '</figure>',
                $toggle => '</details>',
                default => "\n\n",
            };
        }

        return match (true) {
            $layout !== '' => "\n\n".self::box($layout, $attributes)."\n\n",
            $name === 'caption', $name === 'wp_caption' => '<figure>',
            $name === 'embed', ! $toggle && preg_match('/_(column_text|text|code|row|row_inner|column|column_inner|section|group|slider|accordion|tabs|tta_accordion|tta_tabs|divider|separator|empty_space)$/', $name) === 1 => "\n\n",
            in_array($name, self::FORMS, true) => self::tag('x-form', ['tur' => $name, 'no' => $attributes['id'] ?? '', 'ad' => $attributes['title'] ?? '']),
            $toggle => '<details><summary>'.e($attributes['title'] ?? $attributes['question'] ?? '').'</summary>',
            $name === 'gallery' => self::tag('x-galeri', ['no' => $attributes['ids'] ?? $attributes['include'] ?? '', 'tumu' => isset($attributes['ids']) ? '' : '1']),
            default => $this->generic($name, $attributes),
        };
    }

    /** Satır ve sütun, Layout'un tanıdığı adlarla yazılır. */
    private static function box(string $part, array $attributes): string
    {
        preg_match('#^(\d)[/_](\d)$#', $attributes['width'] ?? $attributes['type'] ?? '', $width);
        $class = str_starts_with($part, 'column') ? ($width && $width[2] > 0 ? 'vc_col-sm-'.(int) round(12 * $width[1] / $width[2]) : 'vc_column_container') : ($part === 'section' ? 'section' : 'vc_row');
        $color = $attributes['bg_color'] ?? $attributes['background_color'] ?? (preg_match('/background(?:-color)?:\s*(#[0-9a-f]{3,6}|rgba?\([^)]*\))/i', $attributes['css'] ?? '', $match) ? $match[1] : '');

        return '<div class="'.$class.'"'.(Layout::hex($color) === null ? '' : ' style="background-color: '.Layout::hex($color).'"').'>';
    }

    private function generic(string $name, array $attributes): string
    {
        $html = '';
        $first = function (string ...$names) use ($attributes): string {
            foreach ($names as $key) {
                if (($attributes[$key] ?? '') !== '') {
                    return $attributes[$key];
                }
            }

            return '';
        };
        $image = $first('image', 'images', 'gallery_ids', 'ids', 'image_id', 'image_url', 'img', 'src', 'photo');

        if (preg_match('/^\d+(\s*,\s*\d+)*$/', $image)) {
            $html .= self::tag('x-galeri', ['no' => $image]);
        } elseif (preg_match('/\.(jpe?g|png|gif|webp|avif|bmp|svg)([?#]|$)/i', $image)) {
            $html .= '<img src="'.e($image).'" alt="'.e($first('alt', 'title_text')).'">';
        }

        foreach (['src', 'url', 'link', 'video_url', 'video', 'mp4', 'mp3', 'youtube_url'] as $key) {
            $url = $attributes[$key] ?? '';

            if (VideoUrl::id($url) !== null || preg_match('#^https?://\S+\.(mp4|webm|mov|m4v|mp3|m4a|ogg|wav)([?\#]|$)#i', $url) || (str_contains($name, 'video') && preg_match('#^https?://#', $url))) {
                $html .= self::tag('x-ortam', ['adres' => $url]);
                break;
            }
        }

        $button = $first('button_url', 'btn_link', 'button_link', 'link', 'url', 'href');
        // WPBakery bağlantıyı "url:https%3A%2F%2F…|title:…" biçiminde saklar.
        $button = preg_match('/(?:^|\|)url:([^|]+)/', $button, $found) ? rawurldecode($found[1]) : $button;
        $label = $first('button_text', 'btn_title', 'link_text');
        $heading = $first('title', 'heading', 'text', 'admin_title');

        if ($label === '' && preg_match('/(button|btn)$/', $name)) {
            [$label, $heading] = [$heading, ''];
        }

        if ($heading !== '' && preg_match('/heading|title|blurb|cta|call|box|header|slide|info|service|team|testimonial|tab|counter/', $name)) {
            $html .= '<h3>'.e($heading).'</h3>';
        }

        $html .= ($subtitle = $first('subtitle', 'subhead', 'description')) !== '' ? '<p>'.e($subtitle).'</p>' : '';

        if ($label !== '' && preg_match('#^(https?://|/|mailto:|tel:)#', $button)) {
            $html .= '<p><a href="'.e($button).'">'.e($label).'</a></p>';
        }

        $html === '' && $this->unknown[$name] = true;

        return "\n\n".$html."\n\n";
    }

    /** @return array<string, string> */
    private static function attributes(string $text): array
    {
        // Görsel düzenleyici tırnakları süslü tırnağa çevirmiş olabilir.
        $text = str_replace(['&#8221;', '&#8243;', '&#8220;', '”', '″', '“', '&quot;'], '"', $text);
        preg_match_all('/([\w-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\']+))/u', $text, $matches, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);

        return collect($matches)->mapWithKeys(fn (array $match) => [strtolower($match[1]) => trim(html_entity_decode($match[2] ?? $match[3] ?? $match[4] ?? '', ENT_QUOTES | ENT_HTML5))])->all();
    }

    private static function tag(string $name, array $attributes): string
    {
        return "<$name".implode('', array_map(fn (string $key, string $value) => " $key=\"".e($value).'"', array_keys($attributes), $attributes))."></$name>";
    }
}
