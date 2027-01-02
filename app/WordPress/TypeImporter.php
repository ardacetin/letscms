<?php

namespace App\WordPress;

use App\Entries\EntryField;
use App\Entries\Types;
use App\Enums\EntryFieldType;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\Term;
use App\Models\Type;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Repositories\EntryRepository;
use App\Repositories\PageRepository;
use App\Repositories\TermRepository;
use App\Repositories\TypeRepository;
use App\Settings\Settings;
use App\Support\SiteUrls;
use App\Support\VideoUrl;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/** WordPress'in özel yazı türlerini (ör. portfolio) panelden yönetilen içerik türlerine çevirir. */
class TypeImporter
{
    /** Seçim: "yeni" veya var olan türün "tur-5" biçimindeki adı. */
    public const NEW = 'yeni';

    private const MAX_FIELDS = 30;

    private const MAX_TERMS = 200;

    /** Kategori sayılmayan sınıflamalar: dil, çeviri, biçim ve etiket. */
    private const NOT_CATEGORIES = '/^(post_tag|post_format|language|nav_menu|term_language|.*_translations|translation_priority|.*[_-]tags?)$/';

    /** Özel alan gibi duran tema, sayfa oluşturucu ve SEO ayarları. */
    private const TECHNICAL = '/^(site|ast|theme|astra|nectar|salient|elementor|et_pb|et|fusion|avada|wpb|vc|rank_math|yoast|aioseo|seopress|litespeed|inline_featured|stretched|footer-sml|adv-header|header-|sidebar|portfolio_extra|slide_template|rs_page|wp-|post_views|ppma)[_-]|^(footnotes|views|slide_template|stretched|inline_featured_image|ppma_authors_name)$/i';

    public function __construct(
        private readonly Types $types,
        private readonly TypeRepository $repository,
        private readonly TermRepository $terms,
        private readonly EntryRepository $entries,
        private readonly PageRepository $pages,
        private readonly Settings $settings,
        private readonly SiteUrls $urls,
    ) {}

    public static function typeId(?string $target): ?int
    {
        return preg_match('/^tur-(\d+)$/', (string) $target, $match) ? (int) $match[1] : null;
    }

    /** Seçilen türü açar; kategorilerini ve istenirse özel alanlarını ekler. */
    public function prepare(WordPressImport $import, string $source, string $target, callable $localeOf): void
    {
        $base = $names = $terms = $samples = [];

        foreach ($import->records()->where('type', $source)->whereNotNull('data')->lazyById(200) as $record) {
            $locale = $localeOf($record);

            if ($locale === '') {
                continue;
            }

            $path = Str::after((string) parse_url((string) $record->link, PHP_URL_PATH), (string) parse_url($import->site, PHP_URL_PATH));
            $path = explode('/', trim(Str::after($path, Address::language((string) $record->link, $import->site, $record->locale ?? '-')), '/'));
            count($path) > 1 && $base[$locale][$path[0]] = ($base[$locale][$path[0]] ?? 0) + 1;

            foreach (self::categories($record->data) as $slug => $name) {
                $terms[$slug] = ($terms[$slug] ?? 0) + 1;
                $names[$slug][$locale] ??= Str::limit($name, 110, '');
            }

            foreach ($import->option('alanlar') ? self::values($record->data) : [] as $key => $value) {
                $samples[$key][] = $value;
            }
        }

        $type = $target === self::NEW ? $this->open($source, $base, $import->option('alanlar') ? $this->fields($import, $samples) : []) : $this->types->find((int) self::typeId($target));

        if ($type === null) {
            throw new ImportFailed(__('Seçilen içerik türü aktarım sürerken silindi.'));
        }

        arsort($terms);
        $known = Term::query()->where('type_id', $type->id)->with('slugs')->get()->flatMap(fn (Term $term) => $term->slugs->pluck('term_id', 'slug'))->all();
        $position = (int) Term::query()->where('type_id', $type->id)->max('position');
        $added = 0;

        foreach (array_slice(array_keys($terms), 0, self::MAX_TERMS) as $slug) {
            $slug = (string) $slug;

            if (! isset($known[$slug])) {
                // Yalnızca başka dildeki kayıtlarda geçen kategori sitenin dilinde adsız kalmasın.
                $title = $names[$slug] + [config('site.default_locale') => reset($names[$slug])];
                $known[$slug] = $this->terms->create([
                    'type_id' => $type->id, 'published' => true, 'position' => ++$position, 'title' => $title, 'slug' => array_map(fn () => $slug, $title),
                    'languages' => array_map(fn (string $locale) => ['value' => $locale, 'published' => isset($title[$locale])], getLocales()),
                ])->id;
                $added++;
            }
        }

        $added && $import->count('kategori', $added);
        $import->options = ['turler' => [$source => "tur-$type->id"] + $import->option('turler')] + $import->options;
        $import->info = ['tur_kategorileri' => [$source => array_intersect_key($known, $terms)] + ($import->info['tur_kategorileri'] ?? []),
            'tur_alanlari' => [$source => $this->match($type, array_keys($samples))] + ($import->info['tur_alanlari'] ?? [])] + $import->info;
    }

    /** Kaydın kategorileri ve özel alanları, panel formunun biçiminde. @param array<string, WordPressRecord> $versions */
    public function content(WordPressImport $import, array $versions, Type $type, callable $picture): array
    {
        $main = reset($versions);
        $known = $import->info['tur_kategorileri'][$main->type] ?? [];
        $content = ['term_ids' => array_values(array_unique(array_intersect_key($known, array_merge(...array_map(fn (WordPressRecord $record) => self::categories($record->data), array_values($versions))))))];
        $names = $import->info['tur_alanlari'][$main->type] ?? [];

        foreach ($type->definition()->fields as $field) {
            $key = array_search($field->name, $names, true);

            foreach ($key === false ? [] : $versions as $locale => $record) {
                $value = self::values($record->data)[$key] ?? null;

                if ($value === null) {
                    continue;
                }

                if (in_array($field->type, [EntryFieldType::Image, EntryFieldType::Gallery], true)) {
                    $content['medias'][$field->name] ??= array_map($picture, array_slice($this->pictures($import, (array) $value), 0, $field->type === EntryFieldType::Image ? 1 : null));
                } elseif ($field->type->isTranslatable()) {
                    $content[$field->name][$locale] = $this->text($field, $value);
                } else {
                    $content[$field->name] ??= $value;
                }
            }
        }

        return $content;
    }

    /** Daha önce sayfa olarak aktarılmış kaydı türe taşır; eski adresi yönlendirir, sayfayı çöpe koyar. */
    public function move(WordPressImport $import, WordPressRecord $record, array $versions, callable $picture): void
    {
        $type = $this->types->find((int) self::typeId($import->option('turler')[$record->type] ?? ''));
        $page = $record->target();

        if ($type === null || ! $page instanceof Page || $page->trashed()) {
            return;
        }

        $revisions = $page->revisions()->reorder('id', 'desc')->get();
        $obstacle = match (true) {
            $page->template !== 'standard', $page->deleteObstacle() !== null => __('Alt sayfası veya özel düzeni olduğu için sayfa olarak kaldı.'),
            $this->inMenu($page->id) => __('Menüde kullanıldığı için sayfa olarak kaldı. Menüden çıkarıp dosyayı yeniden yüklerseniz taşınır.'),
            $revisions->isEmpty(), $revisions->first()->isDraft() => __('Yayımlanmamış taslağı olduğu için sayfa olarak kaldı.'),
            default => null,
        };

        if ($obstacle !== null) {
            $record->finish(WordPressRecord::DONE, $obstacle);

            return;
        }

        DB::transaction(function () use ($import, $record, $versions, $type, $page, $revisions, $picture) {
            $old = collect(getLocales())->mapWithKeys(fn (string $locale) => [$locale => $this->urls->page($page, $locale)])->filter()->all();
            $payload = json_decode($revisions->first()->payload, true);
            $content = $this->content($import, $versions, $type, $picture);
            $payload['medias'] = ($payload['medias'] ?? []) + ($content['medias'] ?? []);
            $payload['slug'] = $page->slugs->where('active', true)->pluck('slug', 'locale')->all();
            unset($payload['cmsSaveType'], $payload['template'], $payload['parent_id'], $payload['ust_sayfa']);
            $entry = $this->entries->create([
                'type_id' => $type->id, 'published' => (bool) $page->published, 'publish_start_date' => ContentImporter::date($record),
            ] + $payload + $content);
            $this->pages->delete($page->id);
            WordPressRecord::query()->where(['target_type' => 'pages', 'target_id' => $page->id])->update(['target_type' => 'entries', 'target_id' => $entry->id]);
            $record->refresh();
            $import->count('tasinan');

            foreach ($old as $locale => $from) {
                if (($to = $this->urls->entry($entry, $locale)) !== null) {
                    // Eski WordPress adresi iki kez yönlenmesin.
                    Redirect::query()->where('to_path', $from)->get()->each(fn (Redirect $redirect) => $redirect->from_path === $to ? $redirect->delete() : $redirect->update(['to_path' => $to]));
                    app(Importer::class)->redirect($import, $from, $to);
                }
            }
        });
    }

    public static function isCategory(string $taxonomy): bool
    {
        return preg_match(self::NOT_CATEGORIES, $taxonomy) !== 1;
    }

    /** @return array<string, string> kısa ad => ad */
    public static function categories(array $data): array
    {
        $found = [];

        foreach ($data['terms'] as [$taxonomy, $slug, $name]) {
            $slug = trim(Str::limit(Str::slug($slug) ?: Str::slug($name), 100, ''), '-');

            if (self::isCategory($taxonomy) && $slug !== '' && ! in_array($slug, ['uncategorized', 'kategorisiz'], true)) {
                $found[$slug] = $name;
            }
        }

        return $found;
    }

    /** @return array<string, string|list<string>> */
    private static function values(array $data): array
    {
        // Tema ve SEO eklentilerinin ayarları içerik değildir.
        return ($data['acf'] ?? []) + array_filter($data['fields'], fn (string $key) => preg_match(self::TECHNICAL, $key) !== 1, ARRAY_FILTER_USE_KEY);
    }

    /** @param array<string, array<string, int>> $bases dil => adresin ilk bölümü => sayı */
    private function open(string $source, array $bases, array $fields): Type
    {
        $default = (string) config('site.default_locale');
        $portfolio = preg_match('/portfol|project|proje/i', $source) === 1;
        $title = $portfolio && $default === 'tr' ? __('Portfolyo') : Str::headline($source);
        $base = $archive = [];

        foreach ($bases + [$default => []] as $locale => $counts) {
            arsort($counts);
            $wanted = Str::slug((string) (array_key_first($counts) ?? $title)) ?: 'icerik';
            $slug = $wanted;

            for ($number = 2; $this->types->baseProblem($slug, $locale, null, false) !== null; $number++) {
                $slug = "$wanted-$number";
            }

            $base[$locale] = $slug;
            // Aynı adreste bir sayfa varsa liste sayfası o kalır.
            $archive[] = $this->types->baseProblem($slug, $locale, null, true) === null;
        }

        $type = $this->repository->create(array_filter([
            'title' => $title, 'published' => true, 'starter' => 'bos', 'singular' => $portfolio ? __('Proje') : null,
            'texts' => ['heading' => [$default => $title], 'base' => $base],
        ]) + ['archive' => ! in_array(false, $archive, true), 'repeaters' => ['fields' => $fields]]);

        return $this->types->find($type->id);
    }

    /** @param array<string, list<string|list<string>>> $samples @return list<array<string, mixed>> türün alan tanımı */
    private function fields(WordPressImport $import, array $samples): array
    {
        uasort($samples, fn (array $a, array $b) => count($b) <=> count($a));
        $rows = [];

        foreach (array_slice($samples, 0, self::MAX_FIELDS, true) as $key => $values) {
            $rows[] = ['id' => count($rows) + 1, 'type' => $this->guess($import, $values)->value, 'label' => [config('site.default_locale') => self::label($key)]]
                + (is_array($values[0]) ? ['choices' => [config('site.default_locale') => implode("\n", array_slice(array_unique(array_merge(...array_filter($values, is_array(...)))), 0, 100))]] : []);
        }

        return $rows;
    }

    /** Alanın türü, eski sitedeki bütün değerlerine uyan en dar türdür. */
    private function guess(WordPressImport $import, array $values): EntryFieldType
    {
        $flat = array_merge(...array_map(fn (string|array $value) => (array) $value, $values));
        $lists = array_filter($values, is_array(...)) !== [];
        $all = fn (callable $test) => array_all($flat, fn (string $value) => $test(trim($value)));

        return match (true) {
            $flat !== [] && $all(fn (string $value) => ctype_digit($value)) && count($this->pictures($import, $unique = array_values(array_unique($flat)))) === count($unique) => $lists ? EntryFieldType::Gallery : EntryFieldType::Image,
            $lists => EntryFieldType::Choices,
            $all(fn (string $value) => $value === '0' || $value === '1') => EntryFieldType::Toggle,
            $all(fn (string $value) => preg_match('/^((19|20)\d{2}[01]\d[0-3]\d|\d{4}-\d{2}-\d{2}( \d{2}:\d{2}(:\d{2})?)?)$/', $value) === 1 && self::isDate($value)) => array_any($flat, fn (string $value) => str_contains(trim($value), ' ')) ? EntryFieldType::Moment : EntryFieldType::Date,
            $all(fn (string $value) => preg_match('/^-?(0|[1-9]\d{0,11})(\.\d+)?$/', $value) === 1) => EntryFieldType::Number,
            $all(fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) !== false) => EntryFieldType::Email,
            $all(fn (string $value) => VideoUrl::id($value) !== null) => EntryFieldType::Video,
            $all(fn (string $value) => preg_match('#^https?://\S{3,490}$#i', $value) === 1) => EntryFieldType::Link,
            array_any($flat, fn (string $value) => $value !== strip_tags($value)) => EntryFieldType::RichText,
            array_any($flat, fn (string $value) => mb_strlen($value) > 200 || str_contains(trim($value), "\n")) => EntryFieldType::LongText,
            default => EntryFieldType::Text,
        };
    }

    private static function isDate(string $value): bool
    {
        try {
            return checkdate((int) now()->parse($value)->format('n'), (int) now()->parse($value)->format('j'), (int) now()->parse($value)->format('Y'));
        } catch (Throwable) {
            return false;
        }
    }

    /** Eski alan adı => türdeki alan. @param list<string> $keys @return array<string, string> */
    private function match(Type $type, array $keys): array
    {
        $fields = collect($type->definition()->fields)->keyBy(fn (EntryField $field) => mb_strtolower($field->label(config('site.default_locale'))));

        return collect($keys)->mapWithKeys(fn (string $key) => [$key => $fields->get(mb_strtolower(self::label($key)))?->name])->filter()->all();
    }

    private static function label(string $key): string
    {
        return Str::limit(Str::ucfirst(mb_strtolower(Str::headline($key))), 80, '');
    }

    private function text(EntryField $field, string|array $value): string
    {
        $value = is_array($value) ? implode(', ', $value) : $value;

        return $field->type === EntryFieldType::RichText ? $value : Str::limit(Export::plain($value), $field->type === EntryFieldType::Text ? 250 : 5000, '');
    }

    /** @param list<string> $ids eski sitedeki numaralar @return list<int> medya kitaplığındaki numaralar */
    private function pictures(WordPressImport $import, array $ids): array
    {
        $found = WordPressRecord::query()->where(['site' => $import->site, 'target_type' => 'medias'])->whereIn('source', array_map(fn (string $id) => 'wp:'.trim($id), $ids))->pluck('target_id', 'source');

        return array_values(array_filter(array_map(fn (string $id) => $found->get('wp:'.trim($id)), $ids)));
    }

    private function inMenu(int $page): bool
    {
        foreach (array_filter([$this->settings->live('menuler'), $this->settings->draft('menuler')]) as $menus) {
            foreach ($menus as $rows) {
                if (is_array($rows) && in_array((string) $page, array_map(strval(...), array_column($rows, 'page')), true)) {
                    return true;
                }
            }
        }

        return false;
    }
}
