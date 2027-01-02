<?php

namespace App\WordPress;

use A17\Twill\Facades\TwillBlocks;
use A17\Twill\Models\Media;
use App\Entries\Types;
use App\Enums\PageTemplate;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Repositories\ArticleRepository;
use App\Repositories\EntryRepository;
use App\Repositories\PageRepository;
use App\Support\PageTree;
use App\Support\SitePath;
use App\Support\SiteUrls;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Yazıları sayfa ve haber kayıtlarına çevirir. Önce bütün kayıtlar metinsiz açılır, sonra metinler
 * yazılır; böylece birbirine bağlantı veren yazılar yeni adreslerini bulur.
 */
class ContentImporter
{
    /** Görselin panelde seçilmiş gibi kırpılacağı oranlar; listede olmayan rol ve 0 kırpılmaz. */
    private const RATIOS = ['cover' => ['default' => 16 / 9], 'text_image' => ['default' => 4 / 3], 'column_image' => ['default' => 4 / 3, 'dogal' => 0]];

    private const SEO_TITLES = ['_yoast_wpseo_title', 'rank_math_title', '_aioseo_title', '_seopress_titles_title'];

    private const SEO_DESCRIPTIONS = ['_yoast_wpseo_metadesc', 'rank_math_description', '_aioseo_description', '_seopress_titles_desc'];

    /** Panel gibi, henüz kaydı olmayan bloklara geçici ve büyük bir sayı verir. */
    private int $blockId = 1_000_000_000_000;

    public function __construct(
        private readonly PageRepository $pages,
        private readonly ArticleRepository $articles,
        private readonly EntryRepository $entries,
        private readonly Types $types,
        private readonly TypeImporter $typed,
        private readonly MediaStore $store,
        private readonly SiteUrls $urls,
        private readonly Source $source,
    ) {}

    /** Kaydın sitedeki dili; o dil aktarılmıyorsa boş metin. */
    public function locale(WordPressImport $import, WordPressRecord $record): string
    {
        return $import->option('diller')[$record->locale ?? Plan::defaultLanguage($import)] ?? '';
    }

    public function open(WordPressImport $import, WordPressRecord $record, int $depth = 0): void
    {
        $target = $import->option('turler')[$record->type] ?? '';
        $locale = $this->locale($import, $record);

        if ($target === '' || $locale === '') {
            $record->finish(WordPressRecord::SKIPPED, $target === '' ? __('Bu tür aktarılmıyor.') : __('Bu dil aktarılmıyor.'));

            return;
        }

        $versions = $this->versions($import, $record, WordPressRecord::WAITING);
        $main = reset($versions);
        $parent = $target === 'page' && $main->data['parent'] > 0
            ? WordPressRecord::query()->where(['site' => $import->site, 'source' => 'wp:'.$main->data['parent']])->first() : null;

        if ($parent?->status === WordPressRecord::WAITING && $parent->import_id === $import->id && $depth < 10 && ($import->option('turler')[$parent->type] ?? '') === 'page') {
            $this->open($import, $parent, $depth + 1);
            $parent->refresh();

            // Üst sayfanın çevirisi olarak bu sırada açılmış olabilir.
            if ($record->refresh()->status !== WordPressRecord::WAITING) {
                return;
            }
        }

        $fields = $this->fields($import, $versions, $target);

        if ($target === 'page') {
            $fields += $this->place($import, $versions, $parent);
        }

        DB::transaction(function () use ($target, $fields, $versions) {
            $item = $this->repository($target)->create($fields);

            foreach ($versions as $version) {
                $version->finish(WordPressRecord::OPENED, null, ['target_type' => $item->getTable(), 'target_id' => $item->id]);
            }
        });
    }

    public function fill(WordPressImport $import, WordPressRecord $record, float $deadline): void
    {
        $versions = $this->versions($import, $record, WordPressRecord::OPENED);
        $item = $record->target();

        if (! $item instanceof Page && ! $item instanceof Article && ! $item instanceof Entry) {
            $record->finish(WordPressRecord::SKIPPED, __('Kayıt aktarım sürerken panelden silindi.'));

            return;
        }

        $built = Layout::built(implode('', array_map(fn (WordPressRecord $version) => $version->data['content'], $versions)))
            || array_any($versions, fn (WordPressRecord $version) => isset($version->data['meta']['_elementor_edit_mode']));
        $live = $built || array_any($versions, fn (WordPressRecord $version) => Layout::arranged($version->data['content']));
        $contents = array_map(function (WordPressRecord $version) use ($import, $live, $deadline) {
            $live && microtime(true) >= $deadline && throw new Paused;
            $left = TypeImporter::typeId($import->option('turler')[$version->type] ?? '') === null ? array_keys($version->data['acf'] ?? []) : [];
            $left === [] || $version->remark(__('Özel alanları aktarılmadı: :names', ['names' => implode(', ', $left)]));

            return ($live ? $this->source->html($import, $version) : null) ?? $version->data['content'];
        }, $versions);
        $blocks = $this->convert($import, $versions, $contents, $deadline);
        $target = match (true) {
            $item instanceof Page => 'page',
            $item instanceof Entry => "tur-$item->type_id",
            default => (string) $item->type,
        };
        $fields = $this->fields($import, $versions, $target);
        // Adres başka kayıtla çakıştığında sonuna sayı eklenmiş olabilir.
        $fields['slug'] = collect($versions)->map(fn (WordPressRecord $version, string $locale) => $item->getSlug($locale))->all();
        $fields['published'] = $item->published;
        $fields['blocks'] = $blocks;
        $fields['hide_title'] = $item instanceof Page && ($built || Layout::titled(reset($contents)));

        DB::transaction(function () use ($item, $fields, $versions, $target) {
            $this->repository($target)->update($item->id, $fields + ($item instanceof Page ? $item->only('template', 'parent_id') : []));
            array_map(fn (WordPressRecord $version) => $version->finish(WordPressRecord::DONE), $versions);
        });
    }

    /** Aktarılmış kaydın yalnızca bloklarını eski sitedeki görünümüyle yeniler; başlık, adres ve yayın durumu değişmez. */
    public function refresh(WordPressImport $import, WordPressRecord $record, float $deadline): void
    {
        $item = $record->target();

        if ((! $item instanceof Page && ! $item instanceof Article && ! $item instanceof Entry) || $item->trashed()) {
            return;
        }

        $versions = [];

        foreach ($import->records()->where(['target_type' => $record->target_type, 'target_id' => $record->target_id, 'status' => WordPressRecord::DONE])->orderBy('id')->get() as $version) {
            $locale = $this->locale($import, $version);
            $locale === '' || $versions[$locale] ??= $version;
        }

        $main = (string) config('site.default_locale');
        $versions = isset($versions[$main]) ? [$main => $versions[$main]] + $versions : $versions;

        // Çevirileri aynı sayfada duran kayıtlar bir kez işlenir.
        if ($versions === [] || reset($versions)->id !== $record->id) {
            return;
        }

        $key = "$record->target_type:$record->target_id";
        $revision = $item->revisions()->reorder('id', 'desc')->first();

        if ($revision === null || $revision->isDraft() || $revision->id !== ($import->info['surumler'][$key] ?? null) && $revision->created_at->gt($import->finished_at)) {
            $import->count('yenilenmedi');
            $record->finish(WordPressRecord::DONE, __('Panelde düzenlendiği için tasarımı yenilenmedi.'));

            return;
        }

        $contents = [];

        foreach ($versions as $locale => $version) {
            microtime(true) < $deadline || throw new Paused;
            $contents[$locale] = $this->source->html($import, $version);
        }

        // Bir dili alınamayan sayfa o dilde boş kalmasın.
        if (in_array(null, $contents, true)) {
            $import->count('yenilenmedi');
            $record->finish(WordPressRecord::DONE, __('Eski sitede açık olmadığı için tasarımı yenilenmedi.'));

            return;
        }

        $blocks = $this->convert($import, $versions, $contents, $deadline);
        $payload = json_decode($revision->payload, true);
        unset($payload['cmsSaveType']);
        $payload['slug'] = $item->slugs->where('active', true)->pluck('slug', 'locale')->all();
        $built = $item instanceof Page && (Layout::built(implode('', $contents)) || Layout::titled(reset($contents)));

        DB::transaction(function () use ($import, $key, $item, $payload, $blocks, $built, $versions) {
            $this->repository(match (true) {
                $item instanceof Page => 'page',
                $item instanceof Entry => "tur-$item->type_id",
                default => (string) $item->type,
            })->update($item->id, ['blocks' => $blocks, 'published' => (bool) $item->published] + ($item instanceof Page ? ['hide_title' => $built] + $item->only('template', 'parent_id') : []) + $payload);
            $import->info = ['surumler' => [$key => $item->revisions()->max('id')] + ($import->info['surumler'] ?? [])] + $import->info;
            $import->count('yenilenen');
            array_map(fn (WordPressRecord $version) => $version->finish(WordPressRecord::DONE), $versions);
        });
    }

    /**
     * @param  array<string, WordPressRecord>  $versions
     * @param  array<string, string>  $contents  dil => içerik
     * @return list<array> panelden gönderilmiş biçimde bloklar
     */
    private function convert(WordPressImport $import, array $versions, array $contents, float $deadline): array
    {
        $blocks = [];

        foreach ($versions as $locale => $version) {
            $library = new Library($import, $version, $locale, $this->store, $this->urls, $deadline);
            $blocks[$locale] = (new Converter($library))->convert($contents[$locale]);
            array_map($version->remark(...), $library->notes());

            // Düz yazıda görsel metin sütunuyla aynı genişliktedir.
            if ($version->target_type === 'articles' && ! Layout::built($contents[$locale])) {
                $blocks[$locale] = array_map(fn (array $block) => $block['type'] === 'picture' && $block['plain']['width'] === 'genis' ? array_replace_recursive($block, ['plain' => ['width' => 'orta']]) : $block, $blocks[$locale]);
            }
        }

        // Panelde bunu denetleyici yapar: blok içi tekrarlı alanları tanıtır.
        TwillBlocks::discoverDynamicRepeaters(TwillBlocks::getBlocks());

        $merged = Translations::merge($blocks);

        // Haberin ve kaydın kapağı zaten başında görünür; metnin ilk görseli aynıysa bir kez yeter.
        if (reset($versions)->target_type !== 'pages' && ($cover = $this->cover($import, $versions)) !== null) {
            $first = array_find_key($merged, fn (array $block) => $block['type'] === 'picture' && $block['medias']['picture'][0]['id'] === $cover
                && $block['medias']['picture'][0]['caption'] === [] && array_filter($block['texts']) === []);

            if ($first !== null && $first < 3) {
                array_splice($merged, $first, 1);
            }
        }

        return array_map(fn (array $block) => $this->block($block, 'a17-block-app-'), $merged);
    }

    private function repository(string $target): PageRepository|ArticleRepository|EntryRepository
    {
        return match (true) {
            $target === 'page' => $this->pages,
            TypeImporter::typeId($target) !== null => $this->entries,
            default => $this->articles,
        };
    }

    public function move(WordPressImport $import, WordPressRecord $record): void
    {
        $versions = array_filter($this->versions($import, $record, WordPressRecord::DONE), fn (WordPressRecord $version) => $version->target_type === 'pages' && $version->target_id === $record->target_id);
        $this->typed->move($import, $record, $versions ?: [$record], $this->photo(...));
    }

    private function photo(int $media): array
    {
        return $this->picture(['id' => $media], 'alan');
    }

    /** @return array<string, string> adres adı => ad */
    public static function categories(array $data): array
    {
        $found = [];

        foreach ($data['terms'] as [$taxonomy, $slug, $name]) {
            $slug = trim(Str::limit(Str::slug($slug) ?: Str::slug($name), 40, ''), '-');

            // Etiket, dil ve biçim kategori değildir; "product_cat" gibi sınıflamalar kategori sayılır.
            if (($taxonomy === 'category' || str_ends_with($taxonomy, '_cat') || str_ends_with($taxonomy, 'category')) && $slug !== '' && ! in_array($slug, ['uncategorized', 'kategorisiz', 'genel'], true)) {
                $found[$slug] = $name;
            }
        }

        return $found;
    }

    /** Haberin tek kategorisi vardır: SEO eklentisinde seçilen ana kategori numara olduğu için bulunamaz, ilk kategori alınır. */
    public static function category(array $data): ?string
    {
        return array_key_first(self::categories($data));
    }

    /** Aynı yazının çevirileri; varsayılan dil önce. @return array<string, WordPressRecord> */
    private function versions(WordPressImport $import, WordPressRecord $record, string $status): array
    {
        $records = $record->translations === null ? [$record]
            : $import->records()->where(['translations' => $record->translations, 'type' => $record->type, 'status' => $status])->orderBy('id')->get()->all();
        $versions = [];

        foreach ($status === WordPressRecord::OPENED ? array_filter($records, fn (WordPressRecord $other) => $other->target_id === $record->target_id) : $records as $version) {
            $locale = $this->locale($import, $version);
            $locale === '' || $versions[$locale] ??= $version;
        }

        // Aynı dilde iki kayıt çeviri sayılmaz.
        if (! in_array($record->id, array_column($versions, 'id'), true)) {
            return [$this->locale($import, $record) => $record];
        }

        $default = (string) config('site.default_locale');

        return isset($versions[$default]) ? [$default => $versions[$default]] + $versions : $versions;
    }

    /** @param array<string, WordPressRecord> $versions */
    private function fields(WordPressImport $import, array $versions, string $target): array
    {
        $main = reset($versions);
        $open = array_map(fn (WordPressRecord $version) => $this->isPublic($version, $target), $versions);
        $texts = fn (callable $value) => collect($versions)->map(fn (WordPressRecord $version, string $locale) => $value($version, $locale))->filter(filled(...))->all();

        $fields = [
            'published' => $import->option('yayin') === 'koru' && in_array(true, $open, true),
            'languages' => array_map(fn (string $locale) => ['value' => $locale, 'published' => isset($versions[$locale]) && ($open[$locale] || ! in_array(true, $open, true))], getLocales()),
            'title' => $texts(fn (WordPressRecord $version) => $this->title($version)),
            'slug' => $texts(fn (WordPressRecord $version, string $locale) => $this->slug($version, $locale, $target)),
            'summary' => $texts(fn (WordPressRecord $version) => $this->summary($version, $target)),
            'seo_title' => $texts(fn (WordPressRecord $version) => $this->seo($import, $version, self::SEO_TITLES, 200)),
            'seo_description' => $texts(fn (WordPressRecord $version) => $this->seo($import, $version, self::SEO_DESCRIPTIONS, 320)),
            'noindex' => $this->isHidden($main->data['meta']),
            'medias' => ($cover = $this->cover($import, $versions)) ? ['cover' => [$this->picture(['id' => $cover], 'cover')]] : [],
            'blocks' => [],
        ];

        if ($target === 'page') {
            return $fields;
        }

        if (($type = $this->types->find((int) TypeImporter::typeId($target))) !== null) {
            $own = $this->typed->content($import, $versions, $type, $this->photo(...));

            return ['medias' => $fields['medias'] + ($own['medias'] ?? []), 'type_id' => $type->id, 'publish_start_date' => self::date($main)] + $fields + $own;
        }

        $category = self::category($main->data);

        if ($category !== null && ! in_array($category, $import->info['kategoriler'] ?? [], true)) {
            $main->remark(__('Kategorisi aktarılmadı: :name', ['name' => self::categories($main->data)[$category]]));
            $category = null;
        }

        return $fields + [
            'type' => $target,
            'publish_start_date' => self::date($main),
            'category' => $category,
            'author_name' => $this->author($import, $main->data['author']),
        ];
    }

    private function isPublic(WordPressRecord $record, string $target): bool
    {
        $data = $record->data;
        $note = match (true) {
            $data['locked'] => __('Parolayla korunuyordu; taslak olarak aktarıldı.'),
            $data['status'] === 'private' => __('Özel yazıydı; taslak olarak aktarıldı.'),
            $data['status'] === 'future' && $target === 'page' => __('İleri tarihliydi; sayfada yayın tarihi olmadığı için taslak olarak aktarıldı.'),
            default => null,
        };
        $record->remark($note);

        return $note === null && ($data['status'] === 'publish' || $data['status'] === 'future' && Carbon::parse($data['date'])->isFuture());
    }

    /** Veritabanının tarih türü 1970 öncesini ve 2038 sonrasını tutamaz; arşiv sitelerinde böyle tarihler olur. */
    public static function date(WordPressRecord $record): string
    {
        $date = $record->data['date'] ?? now()->format('Y-m-d H:i:s');
        $fits = max('1970-01-02 00:00:00', min('2037-12-31 00:00:00', $date));
        $fits === $date || $record->remark(__('Tarihi (:date) saklanabilen aralığın dışında; en yakın tarihe alındı.', ['date' => $date]));

        return $fits;
    }

    private function title(WordPressRecord $record): string
    {
        return $record->title !== '' ? $record->title : __('Başlıksız :number', ['number' => $record->data['id']]);
    }

    private function slug(WordPressRecord $record, string $locale, string $target): string
    {
        $slug = Str::limit(Str::slug($record->data['slug']) ?: Str::slug($this->title($record)) ?: 'icerik-'.$record->data['id'], 190, '');
        $taken = $target === 'page' && in_array($slug, [...SitePath::reservedSlugs(), trans('site.search.base', [], $locale)], true);

        return $taken ? $slug.'-sayfasi' : $slug;
    }

    /** Haber kartında özet görünür; WordPress gibi, yazılmamışsa metnin başı alınır. */
    private function summary(WordPressRecord $record, string $target): string
    {
        $excerpt = Export::plain($record->data['excerpt']);

        if ($excerpt === '' && $target !== 'page') {
            $content = (string) preg_replace(['/<(script|style|figcaption|table)\b.*?<\/\1>/si', '/\[\/?[a-z][\w-]*[^\]]*\]/i', '/<\/(p|h\d|li|div)>/i', '#(^|\s)https?://\S+#'], ['', ' ', ' $0', ' '], $record->data['content']);
            $excerpt = Str::limit(Export::plain($content), 200, '…', preserveWords: true);
        }

        return Str::limit($excerpt, 297, '…', preserveWords: true);
    }

    private function seo(WordPressImport $import, WordPressRecord $record, array $keys, int $limit): string
    {
        $text = (string) collect($keys)->map(fn (string $key) => $record->data['meta'][$key] ?? '')->first(filled(...));

        if ($text === '') {
            return '';
        }

        $values = ['title' => $this->title($record), 'post_title' => $this->title($record), 'sep' => '|', 'separator' => '|', 'separator_sa' => '|',
            'sitename' => $import->info['title'], 'sitetitle' => $import->info['title'], 'site_title' => $import->info['title'], 'sitedesc' => $import->info['tagline'], 'tagline' => $import->info['tagline'],
            'excerpt' => Export::plain($record->data['excerpt']), 'post_excerpt' => Export::plain($record->data['excerpt']), 'excerpt_only' => Export::plain($record->data['excerpt'])];
        $template = Str::squish(strtolower(preg_replace('/[%#\s|–-]+/u', ' ', $text)));
        $resolved = Export::plain((string) preg_replace_callback('/%%?([a-z_]+)(?:\([^)]*\))?%%?|#([a-z_]+)/', fn (array $match) => $values[$match[1] ?: $match[2]] ?? '', $text));

        // Yalnızca "başlık | site adı" kalıbıysa sitenin kendi başlık kalıbı geçerli kalır.
        return preg_match('/^(post_)?title( page)?( sep(arator)?(_sa)?)?( site_?(name|title))?$/', $template) ? '' : Str::limit(trim($resolved, ' |–-'), $limit, '');
    }

    private function isHidden(array $meta): bool
    {
        return ($meta['_yoast_wpseo_meta-robots-noindex'] ?? '') === '1' || str_contains($meta['rank_math_robots'] ?? '', 'noindex') || ($meta['_seopress_robots_index'] ?? '') === 'yes';
    }

    private function author(WordPressImport $import, string $login): ?string
    {
        $name = trim($import->info['authors'][$login] ?? '');

        // Kullanıcı adı ve e-posta adresi sitede görünmesin.
        return $name === '' || str_contains($name, '@') || in_array(mb_strtolower($name), [mb_strtolower($login), 'admin'], true) ? null : Str::limit($name, 120, '');
    }

    /** @param array<string, WordPressRecord> $versions */
    private function cover(WordPressImport $import, array $versions): ?int
    {
        foreach ($versions as $version) {
            $id = (int) ($version->data['meta']['_thumbnail_id'] ?? 0);
            $media = $id > 0 ? WordPressRecord::query()->where(['site' => $import->site, 'source' => "wp:$id", 'target_type' => 'medias'])->value('target_id') : null;

            if ($media !== null) {
                return $media;
            }

            $id > 0 && $version->remark(__('Öne çıkan görseli alınamadı.'));
        }

        return null;
    }

    /** Sayfa düzeni ve üst sayfa. @param array<string, WordPressRecord> $versions */
    private function place(WordPressImport $import, array $versions, ?WordPressRecord $parent): array
    {
        $ids = array_column($versions, 'id');

        foreach (['anasayfa' => PageTemplate::Home, 'haberler' => PageTemplate::News] as $option => $template) {
            if (! in_array($import->option($option), $ids, true)) {
                continue;
            }

            if (Page::query()->where('template', $template->value)->doesntExist()) {
                return ['template' => $template->value, 'parent_id' => null];
            }

            reset($versions)->remark(__('":template" düzeni başka bir sayfada kullanılıyor; standart sayfa olarak aktarıldı.', ['template' => $template->label()]));
        }

        $above = $parent?->target();

        if (! $above instanceof Page || $above->trashed() || ! $above->templateEnum()->allowsHierarchy()) {
            return ['template' => 'standard', 'parent_id' => null];
        }

        if (count($above->ancestors()) + 2 > PageTree::LEVELS) {
            reset($versions)->remark(__('Adres en fazla :levels düzey olabildiği için bir üst sayfanın altına alındı.', ['levels' => PageTree::LEVELS]));
            $above = $above->parent;
        }

        return ['template' => 'standard', 'parent_id' => $above->id];
    }

    private function block(array $block, string $prefix): array
    {
        $content = $block['plain'] ?? [];

        foreach ($block['texts'] as $name => $texts) {
            $content[$name] = $texts;
        }

        return [
            'id' => ++$this->blockId,
            'type' => $prefix.($block['type'] ?? ''),
            'editor_name' => 'default',
            'content' => $content,
            'medias' => collect($block['medias'] ?? [])->map(fn (array $pictures, string $role) => array_map(fn (array $picture) => $this->picture($picture, $role), $pictures))->all()
                + collect($block['files'] ?? [])->flatMap(fn (array $files, string $role) => collect($files)->mapWithKeys(fn (int $id, string $locale) => ["{$role}[$locale]" => [['id' => $id]]]))->all(),
            'browsers' => [],
            'blocks' => collect($block['rows'] ?? [])->map(fn (array $rows, string $name) => array_map(fn (array $row) => $this->block(['type' => $name] + $row, 'dynamic-repeater-'), $rows))->all(),
        ];
    }

    private function picture(array $picture, string $role): array
    {
        $media = Media::query()->findOrFail($picture['id']);
        $crop = function (string $name, float $ratio) use ($media): array {
            $ratio = $ratio ?: $media->width / $media->height;
            $width = min($media->width, (int) round($media->height * $ratio));
            $height = min($media->height, (int) round($width / $ratio));

            return ['name' => $name, 'x' => intdiv($media->width - $width, 2), 'y' => intdiv($media->height - $height, 2), 'width' => $width, 'height' => $height];
        };
        $ratios = self::RATIOS[$role] ?? ['default' => 0];

        return [
            'id' => $media->id,
            'crops' => array_combine(array_keys($ratios), array_map($crop, array_keys($ratios), $ratios)),
            // Sayfada ayrıca yazılmamışsa kütüphanedeki alternatif metin geçerlidir.
            'metadatas' => ['custom' => ['altText' => ($picture['alt'] ?? []) ?: null, 'caption' => ($picture['caption'] ?? []) ?: null, 'video' => null]],
        ];
    }
}
