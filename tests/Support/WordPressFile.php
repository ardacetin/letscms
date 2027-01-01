<?php

namespace Tests\Support;

/** Kurgusal bir WordPress sitesinin dışa aktarım dosyası. */
class WordPressFile
{
    public const SITE = 'https://eski.example.org';

    /** @var list<string> */
    private array $items = [];

    public function __construct(private readonly string $site = self::SITE, private readonly string $title = 'Eski Dernek', private readonly string $tagline = 'Kısa tanıtım') {}

    public function add(int $id, string $type, string $title, string $link, string $content = '', array $more = []): self
    {
        $more += ['slug' => basename((string) parse_url($link, PHP_URL_PATH)), 'status' => $type === 'attachment' ? 'inherit' : 'publish', 'parent' => 0, 'order' => 0, 'date' => '2024-03-05 09:30:00',
            'excerpt' => '', 'password' => '', 'terms' => [], 'meta' => [], 'url' => '', 'comments' => 0];
        $xml = '<item><title>'.$this->cdata($title).'</title><link>'.e($link).'</link><dc:creator>'.$this->cdata('ayse').'</dc:creator><description></description>'
            .'<content:encoded>'.$this->cdata($content).'</content:encoded><excerpt:encoded>'.$this->cdata($more['excerpt']).'</excerpt:encoded>'
            ."<wp:post_id>$id</wp:post_id><wp:post_date>".$this->cdata($more['date']).'</wp:post_date><wp:post_date_gmt>'.$this->cdata($more['date']).'</wp:post_date_gmt>'
            .'<wp:post_name>'.$this->cdata($more['slug']).'</wp:post_name><wp:status>'.$this->cdata($more['status'])."</wp:status><wp:post_parent>{$more['parent']}</wp:post_parent><wp:menu_order>{$more['order']}</wp:menu_order>"
            .'<wp:post_type>'.$this->cdata($type).'</wp:post_type><wp:post_password>'.$this->cdata($more['password']).'</wp:post_password>'
            .($more['url'] === '' ? '' : '<wp:attachment_url>'.$this->cdata($more['url']).'</wp:attachment_url>');

        foreach ($more['terms'] as [$domain, $slug, $name]) {
            $xml .= "<category domain=\"$domain\" nicename=\"$slug\">".$this->cdata($name).'</category>';
        }

        foreach ($more['meta'] as $key => $value) {
            $xml .= '<wp:postmeta><wp:meta_key>'.$this->cdata($key).'</wp:meta_key><wp:meta_value>'.$this->cdata((string) $value).'</wp:meta_value></wp:postmeta>';
        }

        $xml .= str_repeat('<wp:comment><wp:comment_author>'.$this->cdata('Yorumcu Kişi').'</wp:comment_author><wp:comment_author_email>'.$this->cdata('yorumcu@example.com').'</wp:comment_author_email><wp:comment_content>'.$this->cdata('Yorum metni').'</wp:comment_content></wp:comment>', $more['comments']);
        $this->items[] = $xml.'</item>';

        return $this;
    }

    public function attachment(int $id, string $file, array $more = []): self
    {
        return $this->add($id, 'attachment', pathinfo($file, PATHINFO_FILENAME), $this->site.'/'.pathinfo($file, PATHINFO_FILENAME).'/', '', $more + ['url' => $this->site.'/wp-content/uploads/2024/03/'.$file]);
    }

    public function menuItem(int $id, string $menu, string $label, int $order, array $meta, int $parent = 0): self
    {
        return $this->add($id, 'nav_menu_item', $label, $this->site."/?p=$id", '', ['order' => $order, 'terms' => [['nav_menu', $menu, ucfirst($menu)]],
            'meta' => $meta + ['_menu_item_type' => 'custom', '_menu_item_menu_item_parent' => $parent]]);
    }

    public function xml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" ?>'."\n".'<!-- WordPress eXtended RSS -->'."\n"
            .'<rss version="2.0" xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/" xmlns:content="http://purl.org/rss/1.0/modules/content/" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:wp="http://wordpress.org/export/1.2/">'
            .'<channel><title>'.e($this->title).'</title><link>'.$this->site.'</link><description>'.e($this->tagline).'</description><language>tr</language><wp:wxr_version>1.2</wp:wxr_version>'
            ."<wp:base_site_url>$this->site</wp:base_site_url><wp:base_blog_url>$this->site</wp:base_blog_url>"
            .'<wp:author><wp:author_id>1</wp:author_id><wp:author_login>'.$this->cdata('ayse').'</wp:author_login><wp:author_email>'.$this->cdata('ayse@example.com').'</wp:author_email><wp:author_display_name>'.$this->cdata('Ayşe Örnek').'</wp:author_display_name></wp:author>'
            .implode("\n", $this->items).'</channel></rss>';
    }

    private function cdata(string $text): string
    {
        return '<![CDATA['.str_replace(']]>', ']]]]><![CDATA[>', $text).']]>';
    }
}
