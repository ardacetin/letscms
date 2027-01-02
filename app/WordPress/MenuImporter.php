<?php

namespace App\WordPress;

use A17\Twill\Models\File;
use App\Entries\Types;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Settings\Publisher;
use App\Settings\Sections\Menus;
use App\Settings\Settings;
use App\Support\ExternalUrl;
use App\Support\SiteUrls;
use Illuminate\Support\Str;

/**
 * Seçilen menüler o yerdeki bağlantıların yerine geçer; eski hâli Menüler bölümünün sürümlerinde durur.
 * İçerik taslak olarak aktarılıyorsa veya yöneticinin yarım kalmış menü taslağı varsa yayımlanmaz.
 */
class MenuImporter
{
    public function __construct(private readonly Settings $settings, private readonly Publisher $publisher, private readonly SiteUrls $urls) {}

    public function run(WordPressImport $import): void
    {
        $places = [];

        foreach ($import->records()->whereIn('type', ['nav_menu_item', 'wp_navigation'])->orderBy('id')->get() as $record) {
            [$key] = Plan::menuOf($record);
            $place = $import->option('menuler')[$key] ?? '';

            if ($place === '') {
                $record->finish(WordPressRecord::SKIPPED);
            } else {
                $places[$place][$key][] = $record;
            }
        }

        $draft = $this->settings->draft('menuler');
        $content = $draft ?? $this->settings->live('menuler');
        $changed = false;

        foreach ($places as $place => $menus) {
            $rows = [];

            foreach ($menus as $records) {
                $this->collect($import, $records, $place === 'header', $rows);
            }

            $rows = $this->withoutEmptyHeadings(array_values($rows));

            // Hiçbir bağlantısı aktarılamayan menü, var olanı boşaltmaz.
            if ($rows !== []) {
                $content[$place] = $rows;
                $changed = true;
            }
        }

        if ($changed) {
            $this->publisher->saveDraft('menuler', $content);
            $publish = $draft === null && $import->option('yayin') === 'koru' && $this->publisher->problems(['menuler']) === [];
            $publish && $this->publisher->publish(['menuler'], __('WordPress menüsü aktarıldı'));
            $import->info = [$publish ? 'menu_yayinda' : 'menu_taslakta' => true] + array_diff_key($import->info, ['menu_yayinda' => 1, 'menu_taslakta' => 1]);
        }
    }

    /** İki dildeki menü aynı yere gidiyorsa aynı sayfaya giden satırlar birleşir. */
    private function collect(WordPressImport $import, array $records, bool $withChildren, array &$rows): void
    {
        $links = [];

        foreach ($records as $record) {
            $record->type === 'wp_navigation' ? array_push($links, ...$this->blockLinks($record)) : $links[] = $this->link($record);
        }

        $links = array_map(fn (array $link) => $link + ['target' => $this->target($import, $link)], $links);
        $locale = $this->locale($import, $links);
        $last = null;
        $add = function (string|int $parent, int $depth, string $above = '') use (&$add, &$rows, &$last, $links, $locale, $withChildren): void {
            $children = array_filter($links, fn (array $link) => (string) $link['parent'] === (string) $parent);
            usort($children, fn (array $a, array $b) => $a['order'] <=> $b['order']);

            foreach ($children as $link) {
                if ($this->isLanguageSwitch($link)) {
                    $link['record']->finish(WordPressRecord::SKIPPED, __('Dil düğmesi sitede kendiliğinden var.'));

                    continue;
                }

                // Alt alta açılan listede "2025" tek başına neyin yılı olduğunu söylemez; başına üstündeki başlık gelir.
                $flat = $withChildren ? Menus::DEPTH + 1 : 1;
                $link['label'] = $depth >= $flat && $above !== '' && self::isYear($link['label'])
                    ? Str::limit($above, Menus::LABEL - 1 - mb_strlen($link['label']), '').' '.$link['label'] : $link['label'];
                $row = $this->row($link, $locale);

                if ($row === null && $depth + 1 >= $flat && $this->holdsYears($link, $links)) {
                    $link['record']->finish(WordPressRecord::DONE, __('Başlık, altındaki yılların adına eklendi.'));
                    $add($link['id'], $depth + 1, $link['label']);

                    continue;
                }

                $first = $row === null ? $this->heading($link, $links, $locale) : null;
                // Üst menüde başlık kendi kademesinde durur; düz listede ilk alt bağlantısına gider.
                $row ??= $withChildren && $first !== null ? ['page' => '', 'file' => '', 'url' => ''] + $first : $first;

                if ($row === null) {
                    $link['record']->finish(WordPressRecord::SKIPPED, __('Menü bağlantısının hedefi aktarılmadı.'));
                } else {
                    $key = fn (array $row) => $row['page'] ?: ($row['file'] === '' ? $row['url'] : 'belge-'.$row['file']);
                    $key = $key($row) ?: 'baslik-'.$key($first);
                    $row += $withChildren ? ['level' => (string) min($depth, Menus::DEPTH)] : [];
                    // Aynı sayfa menüde iki kez geçebilir; yalnızca başka dildeki karşılığı birleşir.
                    while (isset($rows[$key]['label'][$locale])) {
                        $key .= '+';
                    }

                    $rows = isset($rows[$key]) ? array_replace($rows, [$key => ['label' => $rows[$key]['label'] + $row['label']] + $rows[$key]]) : self::insertAfter($rows, $last, $key, $row);
                    $last = $key;
                    $link['record']->finish(WordPressRecord::DONE, str_starts_with($row['url'], $this->urls->absolute('/'))
                        ? __('Bağlantı bu sitenin tam adresiyle yazıldı; alan adı değişirse menüde güncelleyin.') : null);
                }

                $depth < 10 && $add($link['id'], $row === null ? $depth : $depth + 1, $link['label']);
            }
        };
        $add(0, 0);
    }

    /** Yalnızca ikinci dilin menüsünde olan satır, o menüdeki komşusunun yanına girer; sona eklenirse başka başlığın altında kalır. */
    private static function insertAfter(array $rows, int|string|null $last, int|string $key, array $row): array
    {
        $position = $last === null ? count($rows) : array_search((string) $last, array_map(strval(...), array_keys($rows)), true) + 1;
        $next = array_values($rows);

        while (isset($next[$position]) && Menus::level($next[$position]) > Menus::level($row)) {
            $position++;
        }

        return array_slice($rows, 0, $position, true) + [$key => $row] + array_slice($rows, $position, null, true);
    }

    private function link(WordPressRecord $record): array
    {
        $meta = $record->data['meta'];

        return [
            'record' => $record, 'id' => $record->data['id'], 'parent' => (int) ($meta['_menu_item_menu_item_parent'] ?? 0), 'order' => $record->data['order'],
            'label' => $record->title, 'kind' => $meta['_menu_item_type'] ?? 'custom', 'object' => (int) ($meta['_menu_item_object_id'] ?? 0), 'url' => $meta['_menu_item_url'] ?? '', 'name' => $meta['_menu_item_object'] ?? '',
        ];
    }

    /** Blok temalarının gezinme bloğu. @return list<array> */
    private function blockLinks(WordPressRecord $record): array
    {
        $links = [];
        $open = [0];
        preg_match_all('/<!--\s+(\/?)wp:(navigation-link|navigation-submenu|home-link)\s*(\{.*?\})?\s*(\/?)-->/s', $record->data['content'], $matches, PREG_SET_ORDER);

        foreach ($matches as $index => [, $closing, $kind, $json, $single]) {
            if ($closing !== '') {
                count($open) > 1 && array_pop($open);

                continue;
            }

            $data = json_decode($json, true) ?: [];
            $links[] = [
                'record' => $record, 'id' => 'b'.$index, 'parent' => end($open), 'order' => $index, 'label' => Str::limit(Export::plain($data['label'] ?? ''), 200, ''),
                'kind' => $kind === 'home-link' ? 'home' : (isset($data['id']) && ($data['kind'] ?? 'post-type') === 'post-type' ? 'post_type' : 'custom'), 'object' => (int) ($data['id'] ?? 0), 'url' => $data['url'] ?? '', 'name' => $data['type'] ?? '',
            ];
            $single === '' && $open[] = 'b'.$index;
        }

        return $links;
    }

    private function target(WordPressImport $import, array $link): Page|Article|Entry|Type|File|null
    {
        $records = WordPressRecord::query()->where('site', $import->site);
        $isHome = $link['kind'] === 'home' || rtrim((string) preg_replace('/[?#].*$/', '', $link['url']), '/') === $import->site || $link['url'] === '/';
        $address = $link['url'] === '' ? null : Address::content($link['url']);

        $record = match (true) {
            $link['kind'] === 'post_type' => $records->where('source', 'wp:'.$link['object'])->first(),
            $isHome => null,
            $address !== null && $this->isOld($import, $link['url']) => $records->where('address', $address)->first(),
            default => null,
        };
        $record ??= $this->isOld($import, $link['url']) && str_contains($link['url'], '/uploads/')
            ? WordPressRecord::query()->where(['site' => $import->site, 'address' => Address::file($link['url'])])->whereNotNull('target_id')->first() : null;
        // Kategori ve etiket sayfalarının yerini haber listesi tutar.
        $target = match (true) {
            $isHome => Page::query()->where('template', 'home')->first(),
            // Türün liste veya kategori sayfası: içerik türünün kendi listesi.
            in_array($link['kind'], ['taxonomy', 'post_type_archive'], true) && ($type = $this->typeOf($import, $link)) !== null => $type,
            $link['kind'] === 'taxonomy' => Page::query()->where('template', 'news')->first(),
            default => $record?->target(),
        };

        return $target instanceof Page || $target instanceof Article || $target instanceof Entry || $target instanceof Type || $target instanceof File ? $target : null;
    }

    private function typeOf(WordPressImport $import, array $link): ?Type
    {
        $targets = $import->option('turler');
        $source = $link['kind'] === 'post_type_archive' ? $link['name'] : array_find(array_keys($import->info['tur_kategorileri'] ?? []), fn (int|string $type) => $import->records()
            ->where('type', (string) $type)->whereNotNull('data')->limit(200)->get()->contains(fn (WordPressRecord $record) => in_array($link['name'], array_column($record->data['terms'], 0), true)));

        return app(Types::class)->find((int) TypeImporter::typeId($targets[$source] ?? null));
    }

    private function locale(WordPressImport $import, array $links): string
    {
        $default = (string) config('site.default_locale');
        $locales = collect($links)->map(fn (array $link) => $link['kind'] !== 'post_type' ? null : WordPressRecord::query()->where(['site' => $import->site, 'source' => 'wp:'.$link['object']])->first())
            ->filter()->countBy(fn (WordPressRecord $record) => ($import->option('diller')[$record->locale ?? Plan::defaultLanguage($import)] ?? '') ?: $default)->sortDesc();

        return (string) ($locales->keys()->first() ?? $default);
    }

    /** Altındaki bağlantıların hiçbiri aktarılmayan başlık, sondan başa doğru ayıklanır. */
    private function withoutEmptyHeadings(array $rows): array
    {
        for ($index = count($rows) - 1, $kept = []; $index >= 0; $index--) {
            $row = $rows[$index];

            if ($row['page'] !== '' || $row['file'] !== '' || $row['url'] !== '' || ($kept !== [] && Menus::level($kept[0]) > Menus::level($row))) {
                array_unshift($kept, $row);
            }
        }

        return $kept;
    }

    /** WordPress'te "#" adresli başlık yalnızca alt menüyü açar: kendi adı, ilk alt bağlantısının hedefiyle. */
    private function heading(array $link, array $links, string $locale): ?array
    {
        $children = array_filter($links, fn (array $child) => (string) $child['parent'] === (string) $link['id']);
        usort($children, fn (array $a, array $b) => $a['order'] <=> $b['order']);

        foreach ($link['label'] === '' ? [] : $children as $child) {
            if ($row = $this->row($child, $locale) ?? $this->heading($child, $links, $locale)) {
                return ['label' => [$locale => Str::limit($link['label'], Menus::LABEL, '')]] + $row;
            }
        }

        return null;
    }

    private static function isYear(string $label): bool
    {
        return preg_match('/^\d{4}(\s*[-–\/]\s*\d{2,4})?$/u', trim($label)) === 1;
    }

    /** Yalnızca yılları toplayan, kendi sayfası olmayan başlık. */
    private function holdsYears(array $link, array $links): bool
    {
        $children = array_filter($links, fn (array $child) => (string) $child['parent'] === (string) $link['id']);

        return $link['label'] !== '' && $children !== [] && array_all($children, fn (array $child) => self::isYear($child['label']));
    }

    private function row(array $link, string $locale): ?array
    {
        $target = $link['target'];
        $label = Str::limit($link['label'] ?: (string) ($target instanceof Type ? $target->listTitle($locale) : $target?->translateOrDefault($locale)?->title), Menus::LABEL, '');
        $row = ['page' => match (true) {
            $target instanceof Page => (string) $target->id,
            $target instanceof Type => "t$target->id",
            default => '',
        }, 'file' => $target instanceof File ? (string) $target->id : '', 'url' => ''];

        if ($row['page'] === '' && ! $target instanceof File) {
            $url = $target !== null ? $this->urls->for($target, $locale) : ($link['kind'] === 'taxonomy' ? $this->urls->newsIndex($locale) : $link['url']);
            $url = str_starts_with((string) $url, '/') && ! str_starts_with((string) $url, '//') ? $this->urls->absolute($url) : (string) $url;
            $row['url'] = (string) ExternalUrl::clean($url);
        }

        return $row['page'] === '' && $row['file'] === '' && $row['url'] === '' || $label === '' ? null : $row + ['label' => [$locale => $label]];
    }

    /** Eski temanın menüye elle koyduğu "English" bağlantısı; burada aynı sayfanın dilleri arasında dolaşır ve ana sayfayı yanlış adla gösterir. */
    private function isLanguageSwitch(array $link): bool
    {
        $names = collect(glob(lang_path('*/site.php')) ?: [])->map(fn (string $file) => basename(dirname($file)))
            ->flatMap(fn (string $code) => [$code, mb_strtolower((string) __('site.language_name', [], $code))]);

        return $link['target'] instanceof Page && $link['target']->isHome() && $names->contains(mb_strtolower(trim($link['label'])));
    }

    private function isOld(WordPressImport $import, string $url): bool
    {
        $host = fn (string $address) => preg_replace('/^www\./', '', strtolower((string) parse_url($address, PHP_URL_HOST)));

        return in_array($host($url), ['', $host($import->site)], true);
    }
}
