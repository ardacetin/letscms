<?php

namespace App\Library;

use App\Design\Data\Chrome;
use App\Design\Data\Hero;
use App\Design\Data\NewsItem;
use App\Design\DesignRegistry;
use App\Design\Family;
use App\Design\SiteDesign;
use App\Enums\ArticleType;
use App\Settings\Sections\General;
use App\Settings\Settings;
use App\Support\RichText;
use App\Support\SiteTime;

/**
 * ornek.php içeriğini, sitedeki blokların görünümlere verdiği verinin aynısına
 * çevirir. Veritabanına dokunmaz.
 */
final class Sample
{
    public const STATES = [
        'normal' => 'Olağan içerik',
        'uzun-baslik' => 'Uzun başlıklar',
        'gorselsiz' => 'Eksik görseller',
        'uzun-menu' => 'Uzun menü',
        'haber-yok' => 'Haber yok',
        'tek-haber' => 'Tek haber',
        'hizmet-yok' => 'Arama, bülten ve bağış bağlı değil',
    ];

    private const LONG_TITLE = 'Büyükşehir belediyesinin kıyı kullanım planındaki değişikliğe balıkçılardan ve mahalle derneklerinden ortak itiraz geldi';

    private array $content;

    public function __construct(
        private readonly Look $look,
        private readonly SiteDesign $design,
        private readonly string $state = 'normal',
    ) {
        $this->content = require resource_path('library/ornek.php');

        if ($state === 'haber-yok') {
            $this->content['articles'] = [];
        } elseif ($state === 'tek-haber') {
            $this->content['articles'] = array_slice($this->content['articles'], 0, 1);
        } elseif ($state === 'uzun-baslik') {
            foreach ([0, 2, 3] as $index) {
                $this->content['articles'][$index]['title']['tr'] = self::LONG_TITLE;
            }
        } elseif ($state === 'uzun-menu') {
            foreach ($this->content['long_menu'] as $index => $label) {
                $this->content['pages']['long-'.$index] = ['title' => ['tr' => $label], 'slug' => ['tr' => 'uzun-'.$index]];
                $this->content['menus']['header'][] = ['page' => 'long-'.$index];
            }
        }
    }

    public function chrome(): Chrome
    {
        $settings = $this->content['settings'];
        $texts = $this->look->texts;

        return new Chrome(
            name: $this->look->isFictional() ? $this->look->name : (string) app(Settings::class)->live('genel')['name'],
            homeUrl: '/',
            newsUrl: '/haberler',
            menu: $this->menu('header'),
            utility: $this->menu('utility'),
            footerMenu: $this->menu('footer'),
            email: $settings['email'],
            phone: $settings['phone'],
            address: $settings['address'],
            mapUrl: $settings['map_url'],
            social: General::socialLinks($settings),
            hours: Chrome::pairs($settings['hours']['tr']),
            imprint: Chrome::pairs($settings['imprint']['tr']),
            categories: array_map(
                fn (string $key) => $this->design->category($key, 'tr') + ['url' => '/haberler?kategori='.$key, 'active' => false],
                array_keys($this->design->categories()),
            ),
            texts: collect(General::TEXTS)->mapWithKeys(fn (string $name) => [$name => $texts[$name] ?? $settings[$name]['tr'] ?? ''])->all(),
            search: $this->design->service('search'),
            newsletter: $this->design->service('newsletter'),
            donation: $this->design->service('donation'),
            latest: fn (int $limit) => $this->articles($limit),
        );
    }

    public function hero(string $id): Hero
    {
        $block = $this->content['heroes'][$id];
        $fields = app(DesignRegistry::class)->find(Family::Hero, $id)['fields'];
        $content = $block['content'];
        $repeaters = $block['repeaters'] ?? [];
        $image = $this->picture($block['medias']['hero_image'] ?? null);

        return new Hero(
            title: $this->state === 'uzun-baslik' ? self::LONG_TITLE : $content['title']['tr'],
            text: $content['text']['tr'],
            link: $this->link($block),
            image: $image,
            wide: $image,
            gallery: array_values(array_filter(array_map($this->picture(...), $block['medias']['hero_gallery'] ?? []))),
            facts: array_map(fn (array $fact) => [
                'value' => $fact['content']['value']['tr'], 'label' => $fact['content']['label']['tr'],
            ], $repeaters['facts'] ?? []),
            slides: array_values(array_filter(array_map(fn (array $slide) => [
                'title' => $slide['content']['title']['tr'],
                'text' => $slide['content']['text']['tr'],
                'picture' => $this->picture($slide['medias']['slide_image']),
                'link' => $this->link($slide),
            ], $repeaters['slides'] ?? []), fn (array $slide) => $slide['picture'] !== null)),
            links: array_map($this->link(...), $repeaters['links'] ?? []),
            event: isset($content['event_start']) ? [
                'start' => SiteTime::local($content['event_start']),
                'end' => SiteTime::local($content['event_end']),
                'place' => $content['event_place']['tr'],
                'past' => false,
            ] : null,
            campaign: isset($content['campaign_goal']) ? [
                'raised' => (float) $content['campaign_raised'],
                'goal' => (float) $content['campaign_goal'],
                'percent' => (int) floor($content['campaign_raised'] / $content['campaign_goal'] * 100),
            ] : null,
            articles: in_array('articles', $fields, true) ? $this->articles(5) : [],
            search: in_array('search', $fields, true) ? $this->design->service('search') : null,
            tag: 'h1',
        );
    }

    /** @return list<NewsItem> */
    public function articles(int $limit): array
    {
        return array_map(fn (array $article) => new NewsItem(
            title: $article['title']['tr'],
            url: '/haberler/'.$article['slug']['tr'],
            summary: $article['summary']['tr'],
            type: ArticleType::from($article['type'])->publicLabel(),
            date: SiteTime::local($article['publish_start_date']),
            category: $this->category($article['category']),
            author: [
                'name' => $article['author_name'],
                'title' => $article['author_title']['tr'],
                'picture' => $this->picture($article['medias']['author'] ?? null),
            ],
            picture: $this->picture($article['medias']['cover'] ?? null),
        ), array_slice($this->content['articles'], 0, $limit));
    }

    /** Sitenin kendi kategorileri varsa örnek haberler sırayla onlara dağılır. */
    private function category(string $key): ?array
    {
        $keys = array_keys($this->design->categories());

        return $keys === [] ? null : $this->design->category(in_array($key, $keys, true) ? $key : $keys[crc32($key) % count($keys)], 'tr');
    }

    /** Diğer ortak blokların görünüme verdiği veri. */
    public function block(string $type): array
    {
        $block = $this->content['blocks'][$type];
        $content = $block['content'];

        return ['view' => 'blocks.'.['richtext' => 'rich-text', 'textimage' => 'text-image', 'servicecards' => 'service-cards', 'calltoaction' => 'call-to-action'][$type]] + match ($type) {
            'richtext' => ['html' => RichText::render($content['text']['tr'])],
            'textimage' => [
                'video' => null,
                'consent' => null,
                'title' => $content['title']['tr'],
                'html' => RichText::render($content['text']['tr']),
                'picture' => $this->picture($block['medias']['text_image']),
                'side' => $content['side'],
            ],
            'servicecards' => [
                'title' => $content['title']['tr'],
                'layout' => $content['layout'],
                'cards' => array_map(fn (array $card) => [
                    'title' => $card['content']['title']['tr'],
                    'text' => $card['content']['text']['tr'],
                    'picture' => $this->picture($card['medias']['card_image']),
                    'link' => $this->link($card),
                ], $block['repeaters']['cards']),
            ],
            'calltoaction' => ['title' => $content['title']['tr'], 'text' => $content['text']['tr'], 'link' => $this->link($block)],
        };
    }

    /** @return list<array{label: string, url: string, active: bool, description: string, children: list<array>}> */
    private function menu(string $key): array
    {
        $menu = [];

        foreach ($this->content['menus'][$key] as $item) {
            $page = $this->content['pages'][$item['page']];
            $link = [
                'label' => $page['title']['tr'], 'url' => '/'.$page['slug']['tr'], 'external' => false, 'active' => false,
                'description' => $item['description']['tr'] ?? '', 'children' => [],
            ];

            ($item['child'] ?? false) ? $menu[array_key_last($menu)]['children'][] = $link : $menu[] = $link;
        }

        return $menu;
    }

    private function link(array $block): ?array
    {
        $label = $block['content']['link_label']['tr'] ?? '';

        return $label === '' ? null : ['label' => $label, 'url' => '/'.$this->content['pages'][$block['page']]['slug']['tr']];
    }

    private function picture(?array $image): ?array
    {
        if ($image === null || $this->state === 'gorselsiz') {
            return null;
        }

        [$width, $height] = getimagesize(resource_path('library/gorseller/'.$image['file']));
        $src = route('twill.kutuphane.image', basename($image['file'], '.webp'), false);

        return ['src' => $src, 'srcset' => "$src {$width}w", 'width' => $width, 'height' => $height, 'alt' => $image['alt']['tr'], 'caption' => ''];
    }
}
