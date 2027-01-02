<?php

namespace App\Api;

use A17\Twill\Http\Controllers\Admin\MediaLibraryController;
use A17\Twill\Models\File;
use A17\Twill\Models\Media;
use A17\Twill\Repositories\MediaRepository;
use App\Entries\EntryField;
use App\Entries\EntryForm;
use App\Entries\Types;
use App\Enums\EntryFieldType;
use App\Enums\PanelAction;
use App\Http\Requests\Twill\ArticleRequest;
use App\Http\Requests\Twill\ContentRequest;
use App\Http\Requests\Twill\EntryRequest;
use App\Http\Requests\Twill\MediaUploadRequest;
use App\Http\Requests\Twill\PageRequest;
use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Models\Type;
use App\Panel\EditGuard;
use App\Repositories\ArticleRepository;
use App\Repositories\EntryRepository;
use App\Repositories\PageRepository;
use App\Site\Site;
use App\Support\Document;
use App\Support\RichText;
use App\Support\SiteUrls;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Sayfa, haber, içerik türü kayıtları ve görseller. Panelle aynı depoları ve doğrulama kurallarını kullanır;
 * bu yüzden API ile yapılan değişiklik panelin sürümlerinde de görünür ve geri alınabilir.
 */
class ContentStore
{
    public const TYPES = ['pages' => Page::class, 'articles' => Article::class, 'entries' => Entry::class];

    private const TEXTS = ['title', 'summary', 'seo_title', 'seo_description'];

    private const BODY_BLOCK = 'a17-block-app-richtext';

    public function __construct(private readonly Site $site, private readonly SiteUrls $urls, private readonly Access $access) {}

    public function list(array $input): array
    {
        $input = Validator::validate($input, [
            'type' => ['required', Rule::in(array_keys(self::TYPES))],
            'status' => ['nullable', Rule::in(['published', 'draft'])],
            'content_type' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $items = self::TYPES[$input['type']]::query()->with(['translations', ...self::TYPES[$input['type']]::ADDRESS])
            ->when($input['type'] === 'entries' ? ($input['content_type'] ?? null) : null, fn ($query, $own) => $query->where('type_id', $own))
            ->when($input['status'] ?? null, fn ($query, $status) => $query->where('published', $status === 'published'))
            ->when($input['search'] ?? null, fn ($query, $search) => $query->whereHas('translations', fn ($query) => $query->where('title', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderByDesc('id')
            ->paginate($input['per_page'] ?? 20, page: $input['page'] ?? 1);

        return [
            'items' => array_map(fn (Page|Article|Entry $item) => Arr::only($this->describe($item), ['id', 'type', 'content_type', 'status', 'title', 'urls', 'updated_at']), $items->items()),
            'page' => $items->currentPage(), 'pages' => $items->lastPage(), 'total' => $items->total(),
        ];
    }

    public function get(array $input): array
    {
        return $this->describe($this->find($input), full: true);
    }

    public function create(array $input): array
    {
        $type = Validator::validate($input, ['type' => ['required', Rule::in(array_keys(self::TYPES))]])['type'];
        $own = $type === 'entries' ? $this->ownType($input) : null;
        $input = $this->input($type, $input, $own);
        $payload = $this->merge($type, ['published' => false, 'blocks' => [], 'medias' => []] + match ($type) {
            'pages' => ['template' => 'standard'],
            'articles' => ['type' => 'news'],
            default => ['type_id' => $own?->id],
        }, $input, $own);
        $this->check($type, $payload);

        return $this->describe($this->repository($type)->create($payload)->fresh(), full: true);
    }

    public function update(array $input): array
    {
        return $this->exclusive($input, $this->applyUpdate(...));
    }

    private function applyUpdate(Page|Article|Entry $item, array $input): array
    {
        $type = $input['type'];
        $own = $item instanceof Entry ? $item->type : null;
        $changes = $this->input($type, $input, $own);
        $this->needsPublish($item);
        $this->sameVersion($item, $input);

        // Twill kaydı bütün olarak yazar: gönderilmeyen blok ve görsel silinirdi. Bu yüzden son kaydın üstüne işlenir.
        $payload = $this->lastSaved($item);

        if (array_key_exists('body', $changes) && ! $this->bodyEditable($item)) {
            throw ValidationException::withMessages(['body' => __('Bu içerik panelde birden çok blokla düzenlenmiş. Metnini panelden değiştirin.')]);
        }

        $payload = $this->merge($type, $payload, $changes, $own);
        $this->check($type, $payload, $item);

        return $this->describe($this->repository($type)->update($item->id, $payload), full: true);
    }

    public function publish(array $input, bool $published): array
    {
        return $this->exclusive($input, fn (Page|Article|Entry $item, array $input) => $this->applyPublish($item, $input, $published));
    }

    private function applyPublish(Page|Article|Entry $item, array $input, bool $published): array
    {
        abort_if(! $published && $item instanceof Page && $item->isHome(), 422, __('Ana sayfa yayından kaldırılamaz.'));
        $this->sameVersion($item, $input);
        $this->repository($input['type'])->updateBasic($item->id, ['published' => $published]);

        return $this->describe($item->fresh(), full: true);
    }

    public function delete(array $input): array
    {
        return $this->exclusive($input, $this->applyDelete(...));
    }

    private function applyDelete(Page|Article|Entry $item, array $input): array
    {
        $this->needsPublish($item);
        abort_if($item instanceof Page && ($obstacle = $item->deleteObstacle()) !== null, 422, $obstacle ?? '');
        $this->sameVersion($item, $input);
        $this->repository($input['type'])->delete($item->id);

        return ['id' => $item->id, 'deleted' => true, 'note' => __('İçerik panelde Çöp bölümünden geri getirilebilir.')];
    }

    public function media(array $input): array
    {
        $input = Validator::validate($input, ['search' => ['nullable', 'string', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $items = Media::query()->when($input['search'] ?? null, fn ($query, $search) => $query->where(fn ($query) => $query
            ->where('filename', 'like', $like = '%'.addcslashes($search, '%_\\').'%')->orWhere('alt_text', 'like', $like)))
            ->orderByDesc('id')->paginate(30, page: $input['page'] ?? 1);

        return ['items' => array_map($this->describeMedia(...), $items->items()), 'page' => $items->currentPage(), 'pages' => $items->lastPage(), 'total' => $items->total()];
    }

    public function upload(?UploadedFile $file, ?string $alt): array
    {
        $upload = Request::create('/', 'POST', ['qqfilename' => $file?->getClientOriginalName(), 'unique_folder_name' => (string) Str::uuid()], files: array_filter(['qqfile' => $file]));
        Validator::validate($upload->all() + ['alt_text' => $alt], (new MediaUploadRequest)->rules() + ['alt_text' => ['nullable', 'string', 'max:300']], [], ['qqfile' => 'file', 'qqfilename' => 'file']);
        $media = app(MediaLibraryController::class)->storeFile($upload);

        if (filled($alt)) {
            app(MediaRepository::class)->update($media->id, ['alt_text' => $alt]);
        }

        return $this->describeMedia($media->fresh());
    }

    /** @param Closure(Page|Article|Entry, array): array $work aynı kayda gelen iki istek sırayla işlenir */
    private function exclusive(array $input, Closure $work): array
    {
        return EditGuard::exclusive($this->record($this->find($input)), fn () => $work($this->find($input), $input));
    }

    private function find(array $input): Page|Article|Entry
    {
        $input = Validator::validate($input, ['type' => ['required', Rule::in(array_keys(self::TYPES))], 'id' => ['required', 'integer']]);

        return self::TYPES[$input['type']]::query()->find($input['id']) ?? abort(404, __('Bu numarayla içerik yok.'));
    }

    /** Yayındaki içeriğe dokunmak siteyi değiştirir; panelde de yayımlama yetkisi ister. */
    private function needsPublish(Page|Article|Entry $item): void
    {
        if ($item->published) {
            $this->access->require(Scope::PublishContent, PanelAction::Publish);
        }
    }

    /** Okuduktan sonra başkası kaydettiyse değişiklik sessizce ezilmez. */
    private function sameVersion(Page|Article|Entry $item, array $input): void
    {
        $version = Validator::validate($input, ['version' => ['required', 'integer']])['version'];
        abort_if((int) $version !== EditGuard::version($this->record($item)), 409, __('İçerik siz okuduktan sonra değişti. Yeniden okuyup değişikliği güncel hâline uygulayın.'));
    }

    private function record(Page|Article|Entry $item): string
    {
        return $item->getTable().':'.$item->getKey();
    }

    /** API alanlarının biçimi. İçerik kuralları ayrıca panelin doğrulamasından geçer. */
    private function input(string $type, array $input, ?Type $own = null): array
    {
        $texts = [];

        foreach ([...self::TEXTS, 'slug', 'body', 'author_title'] as $field) {
            $texts[$field] = ['sometimes', 'array:'.implode(',', getLocales())];
            $texts["$field.*"] = ['nullable', 'string', 'max:'.($field === 'body' ? 100000 : 500)];
        }

        return Validator::validate(Arr::except($input, ['type', 'id', 'version', 'content_type']), $texts + [
            'languages' => ['sometimes', 'array'],
            'languages.*' => [Rule::in(getLocales())],
            'noindex' => ['sometimes', 'boolean'],
            'cover_id' => ['sometimes', 'nullable', 'integer', Rule::exists(config('twill.medias_table', 'twill_medias'), 'id')],
        ] + match ($type) {
            'articles' => [
                'kind' => ['sometimes', Rule::in(['news', 'announcement'])],
                'category' => ['sometimes', 'nullable', 'string'],
                'author_name' => ['sometimes', 'nullable', 'string', 'max:120'],
                'publish_at' => ['sometimes', 'nullable', 'date'],
            ],
            'entries' => [
                'publish_at' => ['sometimes', 'nullable', 'date'],
                'categories' => ['sometimes', 'array'],
                'categories.*' => ['integer', Rule::exists('terms', 'id')->where('type_id', $own?->id)],
                'fields' => ['sometimes', 'array:'.implode(',', array_map(fn (EntryField $field) => $field->name, $this->writable($own)))],
                'fields.*' => ['nullable'],
            ],
            default => ['parent_id' => ['sometimes', 'nullable', 'integer']],
        });
    }

    /** API alanlarını Twill formunun gönderdiği biçimin üstüne işler. */
    private function merge(string $type, array $payload, array $input, ?Type $own = null): array
    {
        unset($payload['cmsSaveType']);

        foreach ([...self::TEXTS, 'slug', 'author_title'] as $field) {
            if (isset($input[$field])) {
                $payload[$field] = array_replace((array) ($payload[$field] ?? []), $input[$field]);
            }
        }

        if (isset($input['body'])) {
            $block = $payload['blocks'][0] ?? ['id' => (int) (microtime(true) * 1000), 'type' => self::BODY_BLOCK, 'editor_name' => 'default', 'content' => [], 'medias' => [], 'browsers' => [], 'blocks' => []];
            $block['content']['text'] = array_replace((array) ($block['content']['text'] ?? []), array_map(fn (?string $html) => (string) RichText::render($html), $input['body']));
            $payload['blocks'] = [$block];
        }

        if (array_key_exists('cover_id', $input)) {
            $payload['medias']['cover'] = $input['cover_id'] === null ? [] : [$this->cover($input['cover_id'])];
        }

        if (isset($input['languages']) || ! isset($payload['languages'])) {
            $open = $input['languages'] ?? array_keys(array_filter($payload['title'] ?? []));
            $payload['languages'] = array_map(fn (string $locale) => ['value' => $locale, 'published' => in_array($locale, $open, true)], getLocales());
        }

        foreach (['noindex' => 'noindex', ...match ($type) {
            'articles' => ['kind' => 'type', 'category' => 'category', 'author_name' => 'author_name'],
            'entries' => ['categories' => 'term_ids'],
            default => ['parent_id' => 'parent_id'],
        }] as $from => $to) {
            if (array_key_exists($from, $input)) {
                $payload[$to] = $input[$from];
            }
        }

        foreach ($own === null ? [] : $this->writable($own) as $field) {
            if (array_key_exists($field->name, $input['fields'] ?? [])) {
                $this->fill($payload, $field, $input['fields'][$field->name]);
            }
        }

        if (array_key_exists('publish_at', $input)) {
            // Saat dilimi yazılmamışsa sitenin saatidir.
            $payload['publish_start_date'] = $input['publish_at'] === null ? null
                : Carbon::parse($input['publish_at'], config('site.timezone'))->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
        }

        return $payload;
    }

    /** Özel alanın değerini panel formunun biçiminde yazar; null alanı boşaltır. */
    private function fill(array &$payload, EntryField $field, mixed $value): void
    {
        if ($field->type->isMedia()) {
            $ids = array_values(array_map(intval(...), array_filter((array) $value, is_numeric(...))));
            $known = Media::query()->findMany($ids)->modelKeys();

            if (array_diff($ids, $known) !== [] || ($field->type === EntryFieldType::Image && count($ids) > 1)) {
                throw ValidationException::withMessages(["fields.$field->name" => __('Görselin medya numarası geçersiz.')]);
            }

            $payload['medias'][$field->name] = array_map($this->cover(...), $ids);
        } elseif ($field->type === EntryFieldType::Group) {
            $payload['repeaters'][$field->name] = array_values(array_map(fn (mixed $row) => is_array($row) ? $row : [], (array) $value));
        } elseif ($field->type->isTranslatable() && is_array($value)) {
            $payload[$field->name] = array_replace((array) ($payload[$field->name] ?? []), Arr::only($value, getLocales()));
        } else {
            $payload[$field->name] = $value;
        }
    }

    private function cover(int $id): array
    {
        return ['id' => $id, 'metadatas' => ['custom' => ['altText' => null, 'caption' => null, 'video' => null]]];
    }

    /** Belge alanı dile göre ayrı dosya ister; API'de yalnızca okunur. @return list<EntryField> */
    private function writable(?Type $type): array
    {
        return array_values(array_filter($type?->definition()->fields ?? [], fn (EntryField $field) => ! in_array($field->type, [EntryFieldType::Heading, EntryFieldType::Document], true)));
    }

    private function ownType(array $input): Type
    {
        $id = Validator::validate($input, ['content_type' => ['required', 'integer']])['content_type'];

        return app(Types::class)->find((int) $id) ?? throw ValidationException::withMessages(['content_type' => __('Bu numarayla içerik türü yok.')]);
    }

    /** Panelde tanımlı içerik türleri: alanları, seçenekleri ve kategorileri. */
    public function types(): array
    {
        $describe = fn (EntryField $field) => array_filter([
            'name' => $field->name, 'label' => $field->label(), 'kind' => $field->type->value, 'required' => $field->is('required') ?: null,
            'translatable' => $field->type->isTranslatable() ?: null, 'options' => $field->options() ?: null, 'related_type' => $field->related() ?: null,
        ], fn (mixed $value) => $value !== null);

        return ['items' => app(Types::class)->all()->map(fn (Type $type) => [
            'id' => $type->id, 'title' => $type->title, 'published' => (bool) $type->published,
            'urls' => collect($this->site->locales())->mapWithKeys(fn (string $locale) => [$locale => $this->urls->type($type, $locale)])->filter()->map($this->urls->absolute(...))->all(),
            'categories' => collect(app(Types::class)->termChoices($type->id))->map(fn (string $name, int $id) => ['id' => $id, 'name' => $name])->values()->all(),
            'fields' => array_map(fn (EntryField $field) => $describe($field) + ($field->children === [] ? [] : ['fields' => array_map($describe, $field->children)]), $type->definition()->fields),
        ])->values()->all()];
    }

    /** @return array<string, mixed> kaydın özel alanları, list_types çıktısındaki adlarla */
    private function fieldValues(Entry $item): array
    {
        $form = app(EntryForm::class);

        return collect($item->type?->definition()->fields ?? [])->reject(fn (EntryField $field) => $field->type === EntryFieldType::Heading)->mapWithKeys(fn (EntryField $field) => [$field->name => match (true) {
            $field->type === EntryFieldType::Document => $item->files->where('pivot.role', $field->name)->mapWithKeys(fn (File $file) => [$file->pivot->locale => $this->urls->absolute(Document::url($file))])->all(),
            $field->type->isMedia() => $item->medias->where('pivot.role', $field->name)->map($this->describeMedia(...))->values()->all(),
            default => $form->normalize($field, $item->data[$field->name] ?? null),
        }])->all();
    }

    /** Panel formunun kuralları: yayındaki dilde başlık, ayrılmış adres, izinli blok, tanımlı kategori. */
    private function check(string $type, array $payload, Page|Article|Entry|null $item = null): void
    {
        /** @var ContentRequest $request */
        $request = ['pages' => PageRequest::class, 'articles' => ArticleRequest::class, 'entries' => EntryRequest::class][$type]::create('/', 'PUT', $payload);
        $request->setRouteResolver(fn () => new class(Str::singular($type), $item?->id)
        {
            public function __construct(private readonly string $name, private readonly ?int $id) {}

            public function parameter(string $name, mixed $default = null): mixed
            {
                return $name === $this->name ? $this->id : $default;
            }
        });

        Validator::validate($payload, $request->rulesForUpdate(), [], $request->attributes());
    }

    /** Panelde "taslak sürüm" olarak bekleyen kayıtlar yayındaki içeriği yansıtmaz; atlanır. */
    private function lastSaved(Page|Article|Entry $item): array
    {
        $payload = $item->revisions()->reorder('id', 'desc')->get()->first(fn ($revision) => ! $revision->isDraft())?->payload;
        abort_if($payload === null, 409, __('Bu içerik henüz panelden kaydedilmemiş. Panelde bir kez kaydedin.'));

        $payload = json_decode($payload, true);
        // Panel formu adresi her kayıtta gönderir; başlık değişince adres kendiliğinden değişmesin.
        $payload['slug'] = array_replace((array) ($payload['slug'] ?? []), $item->slugs->where('active', true)->pluck('slug', 'locale')->all());

        // Panel formu üst sayfayı iki adla kaydeder; eski seçim, API'nin yazdığı yeni üst sayfanın denetimini atlatmasın.
        unset($payload['ust_sayfa']);
        $payload = ($item instanceof Page ? ['parent_id' => $item->parent_id] : []) + $payload;

        if (! $item instanceof Entry) {
            $payload = $this->repository($item->getTable())->known($payload);
        }

        // Yayın durumu listeden de değiştirilebilir; o işlem sürüm oluşturmaz.
        return ['published' => (bool) $item->published] + $payload;
    }

    private function bodyEditable(Page|Article|Entry $item): bool
    {
        $blocks = $item->blocks->whereNull('parent_id');

        return $blocks->isEmpty() || ($blocks->count() === 1 && $blocks->first()->type === Str::after(self::BODY_BLOCK, 'a17-block-'));
    }

    private function repository(string $type): PageRepository|ArticleRepository|EntryRepository
    {
        return app(['pages' => PageRepository::class, 'articles' => ArticleRepository::class, 'entries' => EntryRepository::class][$type]);
    }

    private function describe(Page|Article|Entry $item, bool $full = false): array
    {
        $texts = fn (string $field) => $item->translations->pluck($field, 'locale')->filter()->all();
        $active = $item->translations->where('active', true)->pluck('locale')->intersect($this->site->locales())->values()->all();
        $starts = $item instanceof Page ? null : $item->publish_start_date;

        $summary = [
            'id' => $item->id,
            'type' => $item->getTable(),
            ...($item instanceof Entry ? ['content_type' => $item->type_id] : []),
            'status' => ! $item->published ? 'draft' : ($starts?->isFuture() ? 'scheduled' : 'published'),
            'title' => $texts('title'),
            'urls' => collect($active)->mapWithKeys(fn (string $locale) => [$locale => $this->urls->for($item, $locale)])->filter()->map($this->urls->absolute(...))->all(),
            'updated_at' => $item->updated_at?->toIso8601String(),
        ];

        if (! $full) {
            return $summary;
        }

        $blocks = $item->blocks->whereNull('parent_id')->sortBy('position')->values();
        $cover = $item->medias->first(fn (Media $media) => $media->pivot->role === 'cover');

        return $summary + [
            'version' => EditGuard::version($this->record($item)),
            'languages' => $active,
            'slug' => $item->slugs->where('active', true)->pluck('slug', 'locale')->all(),
            'summary' => $texts('summary'),
            'body' => $this->bodyEditable($item) ? array_filter((array) ($blocks->first()?->input('text') ?? [])) : null,
            'body_editable' => $this->bodyEditable($item),
            'blocks' => $blocks->pluck('type')->all(),
            'cover' => $cover ? $this->describeMedia($cover) : null,
            'seo_title' => $texts('seo_title'),
            'seo_description' => $texts('seo_description'),
            'noindex' => (bool) $item->noindex,
        ] + match (true) {
            $item instanceof Article => [
                'kind' => $item->type, 'category' => $item->category, 'author_name' => $item->author_name,
                'author_title' => $texts('author_title'), 'publish_at' => $starts?->toIso8601String(),
            ],
            $item instanceof Entry => ['categories' => array_values((array) $item->terms), 'fields' => $this->fieldValues($item), 'publish_at' => $starts?->toIso8601String()],
            default => ['template' => $item->template, 'parent_id' => $item->parent_id],
        };
    }

    private function describeMedia(Media $media): array
    {
        return ['id' => $media->id, 'filename' => $media->filename, 'width' => $media->width, 'height' => $media->height, 'alt_text' => $media->alt_text];
    }
}
