<?php

namespace App\WordPress;

use A17\Twill\Models\File;
use A17\Twill\Models\Media;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\WordPressImport;
use App\Models\WordPressRecord;
use App\Support\Document;
use App\Support\SiteUrls;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Bir yazı çevrilirken sorulanlar: bu görselin, belgenin, formun ve bağlantının yeni sitedeki karşılığı ne? */
class Library
{
    /** @var list<string> */
    private array $notes = [];

    /** @param float $deadline bu andan sonra yeni dosya indirilmez */
    public function __construct(
        private readonly WordPressImport $import,
        private readonly WordPressRecord $record,
        private readonly string $locale,
        private readonly MediaStore $store,
        private readonly SiteUrls $urls,
        private readonly float $deadline,
    ) {}

    /** @return list<string> */
    public function notes(): array
    {
        return array_values(array_unique($this->notes));
    }

    public function note(string $note): void
    {
        $this->notes[] = $note;
    }

    /** Dışa aktarımda kaydı olmayan (başka siteden gösterilen) görsel de indirilir. */
    public function image(int $id, string $url): ?int
    {
        $record = ($id > 0 ? $this->source("wp:$id") : null) ?? ($url === '' ? null : $this->byFile($url) ?? $this->fetch($url));

        return $record?->target_type === 'medias' ? $record->target_id : null;
    }

    /** Görselin gerçek genişliği; küçük görsel sayfada büyütülmez. */
    public function width(int $media): int
    {
        return (int) Media::query()->whereKey($media)->value('width');
    }

    /** Adres, haber veya duyuru olarak aktarılan bir yazıya mı ait? */
    public function isNews(string $url): bool
    {
        $address = $this->isOld($url) ? Address::content($url) : null;

        return $address !== null && WordPressRecord::query()->where(['site' => $this->import->site, 'address' => $address, 'target_type' => 'articles'])->exists();
    }

    public function document(string $url): ?int
    {
        $record = preg_match('/\.([a-z]{3,4})([?#]|$)/i', $url, $match) && isset(Document::TYPES[strtolower($match[1])])
            ? $this->byFile($url) ?? ($this->isOld($url) ? $this->fetch($url) : null) : null;

        return $record?->target_type === 'files' ? $record->target_id : null;
    }

    /** Yeni adres; dış bağlantı olduğu gibi kalır, hedefi olmayan bağlantı null döner. */
    public function link(string $url): ?string
    {
        if ($url === '' || $url[0] === '#' || preg_match('/^(javascript|data):/i', $url)) {
            return null;
        }

        if (! $this->isOld($url)) {
            return preg_match('#^(https?:|mailto:|tel:|//)#i', $url) ? $url : null;
        }

        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $fragmentless = (string) preg_replace('/#.*$/', '', $url);

        if (($id = (int) ($query['page_id'] ?? $query['p'] ?? $query['attachment_id'] ?? 0)) > 0) {
            return $this->target($this->source("wp:$id"));
        }

        if (preg_match('/\.[a-z0-9]{2,5}$/i', (string) parse_url($fragmentless, PHP_URL_PATH))) {
            $file = $this->document($fragmentless);

            return $file !== null ? Document::url(File::query()->findOrFail($file)) : $this->target($this->byFile($fragmentless));
        }

        $path = Str::after((string) parse_url($fragmentless, PHP_URL_PATH), (string) parse_url($this->import->site, PHP_URL_PATH));

        if (trim($path, '/') === '') {
            return $this->urls->home($this->locale);
        }

        $address = Address::content($fragmentless);
        $record = $address ? WordPressRecord::query()->where(['site' => $this->import->site, 'address' => $address])->first() : null;

        if ($record !== null) {
            return $this->target($record);
        }

        if (preg_match('#^/?([a-z]{2}/)?(category|kategori|tag|etiket|author|yazar|\d{4})/#i', $path)) {
            return $this->urls->newsIndex($this->locale);
        }

        $this->note(__('Karşılığı bulunamayan iç bağlantı: :url', ['url' => Str::limit($url, 300)]));

        return '/'.ltrim($path, '/');
    }

    public function form(string $kind, string $id, string $title): ?int
    {
        $forms = fn (): Builder => WordPressRecord::query()->where(['site' => $this->import->site, 'target_type' => 'forms']);

        if ($kind === 'contact-form-7') {
            return ($forms()->where('address', Address::form($id))->first() ?? ($title === '' ? null : $forms()->where('title', $title)->first()) ?? $this->source("wp:$id"))?->target_id;
        }

        $record = $kind === 'wpforms' ? $this->source("wp:$id") : null;

        return $record?->target_type === 'forms' ? $record->target_id : null;
    }

    /** Numarasız [gallery], yazıya yüklenmiş bütün görselleri gösterir. @return list<int> */
    public function attached(): array
    {
        return WordPressRecord::query()->where(['site' => $this->import->site, 'type' => 'attachment', 'data->parent' => $this->record->data['id'], 'target_type' => 'medias'])
            ->orderBy('id')->pluck('source')->map(fn (string $source) => (int) substr($source, 3))->all();
    }

    public function reusable(int $id): string
    {
        return (string) ($this->source("wp:$id")?->data['content'] ?? '');
    }

    private function target(?WordPressRecord $record): ?string
    {
        $target = $record?->target_id ? $record->target() : null;

        return match (true) {
            $target instanceof Page, $target instanceof Article, $target instanceof Entry => $this->urls->for($target, $this->locale) ?? $this->urls->for($target, (string) config('site.default_locale')),
            $record?->target_type === 'files' && $target !== null => Document::url($target),
            $record?->target_type === 'medias' && $target !== null => (string) parse_url(Storage::disk(config('twill.media_library.disk'))->url($target->uuid), PHP_URL_PATH),
            default => null,
        };
    }

    private function source(string $source): ?WordPressRecord
    {
        return WordPressRecord::query()->where(['site' => $this->import->site, 'source' => $source])->first();
    }

    private function byFile(string $url): ?WordPressRecord
    {
        $variants = Address::variants($url);
        $found = WordPressRecord::query()->where('site', $this->import->site)->whereIn('address', $variants)->whereNotNull('target_id')->get();

        return $found->sortBy(fn (WordPressRecord $record) => array_search($record->address, $variants, true))->first();
    }

    private function fetch(string $url): ?WordPressRecord
    {
        $url = preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $url) ? $url : $this->origin().'/'.ltrim($url, '/');
        $address = Address::file($url);
        $known = $this->source("url:$address");

        if ($known !== null) {
            return $known;
        }

        microtime(true) < $this->deadline || throw new Paused;
        $record = new WordPressRecord(['import_id' => $this->import->id, 'site' => $this->import->site, 'source' => "url:$address", 'type' => 'attachment',
            'title' => Str::limit(basename(rawurldecode((string) parse_url($url, PHP_URL_PATH))), 200, ''), 'link' => $url, 'address' => $address]);

        try {
            $record->done($this->store->store($url, online: ! ($this->import->info['ulasilamiyor'] ?? false) || ! $this->isOld($url)));
        } catch (ImportFailed $problem) {
            $record->finish(WordPressRecord::FAILED, $problem->getMessage());
        }

        return $record;
    }

    private function isOld(string $url): bool
    {
        $host = fn (string $address) => preg_replace('/^www\./', '', strtolower((string) parse_url(str_starts_with($address, '//') ? "https:$address" : $address, PHP_URL_HOST)));

        return ! preg_match('/^(mailto|tel):/i', $url) && in_array($host($url), ['', $host($this->import->site)], true);
    }

    private function origin(): string
    {
        $parts = parse_url($this->import->site);

        return ($parts['scheme'] ?? 'https').'://'.($parts['host'] ?? '');
    }
}
