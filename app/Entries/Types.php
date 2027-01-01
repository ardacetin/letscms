<?php

namespace App\Entries;

use App\Enums\EntryFieldType;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Term;
use App\Models\Type;
use App\Site\Site;
use App\Support\SitePath;
use App\Support\SiteUrls;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/** Panelde tanımlı içerik türleri; bir istekte bir kez okunur. */
class Types
{
    /** @var Collection<int, Type>|null */
    private ?Collection $all = null;

    /** @var array<int, Collection<int, Term>> */
    private array $terms = [];

    /** @var array<string, bool> */
    private array $filled = [];

    public function __construct(private readonly Site $site) {}

    /** @return Collection<int, Type> */
    public function all(): Collection
    {
        try {
            return $this->all ??= Type::query()->orderBy('id')->get()->keyBy('id')->toBase();
        } catch (QueryException $exception) {
            // Yeni sürümün dosyaları yüklendi ama veritabanı henüz güncellenmedi; site açık kalır.
            return $exception->getCode() === '42S02' ? collect() : throw $exception;
        }
    }

    /** @return Collection<int, Type> sitede yayında olan türler */
    public function live(): Collection
    {
        return $this->all()->filter(fn (Type $type) => $type->published);
    }

    public function find(int $id): ?Type
    {
        return $this->all()->get($id);
    }

    /** Önizlenen türün kaydedilmemiş alanları, bu istekte kayıtlarına da uygulanır. */
    public function pretend(Type $type): void
    {
        $this->all = $this->all()->put($type->id, $type);
    }

    public function forget(): void
    {
        $this->all = null;
        $this->terms = $this->filled = [];
    }

    /** @return Collection<int, Term> türün yayındaki kategorileri, sırasıyla */
    public function terms(int $type): Collection
    {
        return $this->terms[$type] ??= Term::query()->where('type_id', $type)->where('published', true)
            ->with(['translations', 'slugs'])->orderBy('position')->orderBy('id')->get()->keyBy('id')->toBase();
    }

    /** Adresin ilk bölümü bu dilde hangi türün? */
    public function at(string $segment, string $locale, bool $archive = false): ?Type
    {
        return $this->live()->first(fn (Type $type) => $type->baseIn($locale) === $segment && (! $archive || $this->opens($type, $locale)));
    }

    /** Adresi değiştirilmeden önce bu bölümü kullanan tür. */
    public function formerlyAt(string $segment, string $locale): ?Type
    {
        return $this->live()->first(fn (Type $type) => in_array($segment, $type->old_bases[$locale] ?? [], true));
    }

    /** Liste sayfası varsayılan dilde hep açıktır; diğer dillerde, o dilde bir kayıt yayımlanınca açılır. */
    public function opens(Type $type, string $locale): bool
    {
        return $type->published && $type->option('archive') && $type->baseIn($locale) !== '' && ($locale === $this->site->defaultLocale() || $this->filled["$type->id.$locale"] ??= Entry::query()->where('type_id', $type->id)->published()->visible()->withActiveTranslations($locale)->exists());
    }

    /** @return list<string> bütün türlerin bu türdeki alanlarının medya rolleri */
    public function roles(EntryFieldType ...$types): array
    {
        return $this->all()->flatMap(fn (Type $type) => array_map(fn (EntryField $field) => $field->name, $type->definition()->of(...$types)))->unique()->values()->all();
    }

    /** @return array<int, string> taslaklar da içinde, türün bütün kategorileri */
    public function termChoices(int $type): array
    {
        return Term::query()->where('type_id', $type)->with('translations')->orderBy('position')->orderBy('id')->get()
            ->mapWithKeys(fn (Term $term) => [$term->id => $term->name() ?: __('Başlıksız')])->all();
    }

    /** @return array<int, string> türün kayıtları: numara => ad */
    public function choices(int $type): array
    {
        return Entry::query()->where('type_id', $type)->with('translations')->orderByDesc('id')->get()
            ->mapWithKeys(fn (Entry $entry) => [$entry->id => self::title($entry)])->all();
    }

    /** Bu adres türün liste sayfasında kullanılabilir mi? Kullanılamıyorsa nedeni. */
    public function baseProblem(string $base, string $locale, ?int $type, bool $archive): ?string
    {
        $urls = app(SiteUrls::class);

        return match (true) {
            in_array($base, SitePath::reservedSlugs(), true), $base === trans('site.search.base', [], $locale) => __('":base" adresi sistem tarafından kullanılıyor. Başka bir adres yazın.', ['base' => $base]),
            $base === $urls->newsBase($locale) => __('":base" adresini haberler kullanıyor. Başka bir adres yazın.', ['base' => $base]),
            ($other = $this->all()->first(fn (Type $other) => $other->id !== $type && $other->baseIn($locale) === $base)) !== null => __('":base" adresini ":other" türü kullanıyor. Başka bir adres yazın.', ['base' => $base, 'other' => $other->title]),
            $archive && $this->pageAt($base, $locale) => __('":base" adresinde bir sayfa var. Başka bir adres yazın, sayfanın adresini değiştirin veya "Liste sayfası" seçeneğini kapatın.', ['base' => $base]),
            default => null,
        };
    }

    private function pageAt(string $slug, string $locale): bool
    {
        return Page::query()->whereNull('parent_id')->whereHas('slugs', fn ($slugs) => $slugs->where(['slug' => $slug, 'locale' => $locale, 'active' => true]))->exists();
    }

    public static function title(Entry $entry): string
    {
        return (string) ($entry->title ?: $entry->translations->pluck('title')->filter()->first() ?: __('Başlıksız')).($entry->published ? '' : ' ('.__('taslak').')');
    }
}
