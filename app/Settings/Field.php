<?php

namespace App\Settings;

use A17\Twill\Services\Forms\Fields\Checkbox;
use A17\Twill\Services\Forms\Fields\Checkboxes;
use A17\Twill\Services\Forms\Fields\Color;
use A17\Twill\Services\Forms\Fields\DatePicker;
use A17\Twill\Services\Forms\Fields\Input;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\Select;
use A17\Twill\Services\Forms\InlineRepeater;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Site\Languages;
use App\Site\Site;
use App\Support\SiteTime;
use Closure;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Panelde yönetilen tek bir ayar alanı.
 *
 * Aynı tanım Twill form alanını, sunucu doğrulamasını, varsayılanı, saklanan
 * biçimi ve yayın özetindeki okunur değeri üretir; ayar başka yerde tanımlanmaz.
 */
final class Field
{
    public mixed $default = null;

    public bool $translatable = false;

    private ?string $matchBy = null;

    private ?string $slugOf = null;

    /** Ayar paketiyle başka bir kuruluma taşınabilir mi? */
    public bool $portable = true;

    /** @var list<mixed> */
    public array $rules = [];

    /** @var list<self> */
    public array $fields = [];

    private ?string $note = null;

    private array $noteValues = [];

    private ?string $placeholder = null;

    private array|Closure $options = [];

    private ?int $max = null;

    private ?int $min = null;

    private int $rows = 3;

    private ?string $trigger = null;

    private ?string $titleField = null;

    private ?array $visible = null;

    private float $ratio = 0;

    private bool $time = true;

    /** Panel dilindeki ad. Alan, oturumdaki kullanıcı bilinmeden kurulabildiği için okunurken çevrilir. */
    public string $label {
        get => __($this->text);
    }

    private function __construct(public readonly string $type, public readonly string $name, private readonly string $text) {}

    public static function text(string $name, string $label, int $max = 190): self
    {
        return (new self('text', $name, $label))->max($max);
    }

    public static function textarea(string $name, string $label, int $max = 500, int $rows = 3): self
    {
        $field = (new self('textarea', $name, $label))->max($max);
        $field->rows = $rows;

        return $field;
    }

    public static function number(string $name, string $label, int $min, int $max): self
    {
        $field = new self('number', $name, $label);
        [$field->min, $field->max] = [$min, $max];

        return $field;
    }

    /** Kesirli olabilen ölçü veya tutar. */
    public static function decimal(string $name, string $label): self
    {
        return new self('decimal', $name, $label);
    }

    /** @param array<string, string>|Closure $options değer => Türkçe ad */
    public static function select(string $name, string $label, array|Closure $options): self
    {
        $field = new self('select', $name, $label);
        $field->options = $options;

        return $field;
    }

    /** @param array<string, string>|Closure $options birden çok seçim */
    public static function choices(string $name, string $label, array|Closure $options): self
    {
        $field = new self('choices', $name, $label);
        $field->options = $options;
        $field->default = [];

        return $field;
    }

    public static function toggle(string $name, string $label): self
    {
        return (new self('toggle', $name, $label))->default(false);
    }

    public static function color(string $name, string $label): self
    {
        return new self('color', $name, $label);
    }

    public static function date(string $name, string $label, bool $time = true): self
    {
        $field = new self('date', $name, $label);
        $field->time = $time;

        return $field;
    }

    /** @param float $ratio genişlik / yükseklik; 0 serbest kırpma */
    public static function media(string $name, string $label, float $ratio = 0): self
    {
        $field = new self('media', $name, $label);
        $field->ratio = $ratio;
        $field->portable = false;

        return $field;
    }

    /** Şifreli saklanır, maskeli gösterilir. İçerikte yalnızca kayıt numarası durur. */
    public static function secret(string $name, string $label): self
    {
        $field = new self('secret', $name, $label);
        $field->portable = false;

        return $field;
    }

    /**
     * @param  list<self>  $fields
     * @param  int|null  $max  boşsa satır sayısı sınırsızdır
     */
    public static function repeater(string $name, string $label, array $fields, string $titleField, ?int $max = null): self
    {
        $field = new self('repeater', $name, $label);
        $field->fields = $fields;
        $field->titleField = $titleField;
        $field->max = $max;
        $field->default = [];

        return $field;
    }

    public function default(mixed $value): self
    {
        $this->default = $value;

        return $this;
    }

    /** Hazır satırı kayıtlı satırla eşleştiren alan; yeni açılan dilin metinleri buradan bulunur. */
    public function matchBy(string $field): self
    {
        $this->matchBy = $field;

        return $this;
    }

    /** Tekrarlı satırda boş bırakılınca aynı satırın verilen alanından üretilen kısa ad. */
    public function slugOf(string $field): self
    {
        $this->slugOf = $field;

        return $this;
    }

    public function translatable(): self
    {
        $this->translatable = true;

        return $this;
    }

    /** @param array<string, string> $values metindeki :ad yerlerine gelecek değerler */
    public function note(string $note, array $values = []): self
    {
        $this->note = $note;
        $this->noteValues = $values;

        return $this;
    }

    public function placeholder(string $placeholder): self
    {
        $this->placeholder = $placeholder;

        return $this;
    }

    public function trigger(string $text): self
    {
        $this->trigger = $text;

        return $this;
    }

    public function rules(mixed ...$rules): self
    {
        $this->rules = $rules;

        return $this;
    }

    /** Bu kuruluma özgü değer (ör. iletişim bilgisi, ölçüm kimliği); ayar paketine girmez. */
    public function siteOnly(): self
    {
        $this->portable = false;

        return $this;
    }

    /** Dört kısa seçenek (roldeki yetkiler) tek satıra sığar. */
    private function columns(): int
    {
        $labels = $this->options();

        return count($labels) < 4 ? 0 : (count($labels) === 4 && max(array_map(mb_strlen(...), $labels)) < 20 ? 4 : 2);
    }

    /** Yan yana iki alan sığan formda yarım satır yeten alan. */
    public function isShort(): bool
    {
        return match ($this->type) {
            'select', 'number', 'decimal', 'color', 'date' => mb_strlen((string) $this->note) < 90,
            'text' => $this->max <= 255 && mb_strlen((string) $this->note) < 90,
            default => false,
        };
    }

    /** Alanı yalnızca başka bir alan verilen değerdeyken gösterir; gizlenen değer silinmez. */
    public function showWhen(string $field, mixed $value): self
    {
        $this->visible = [$field, $value];

        return $this;
    }

    /** Alanı yalnızca başka bir alanda seçim yapılmışken gösterir. */
    public function showWhenFilled(string $field): self
    {
        $this->visible = [$field, ['', null], false];

        return $this;
    }

    /** Kapalı bir aracın ayarları formu doldurmaz; kendi koşulu olan alan onu korur. */
    public function within(self $switch): self
    {
        if ($this->visible === null && $this !== $switch && ! in_array($this->type, ['repeater', 'media'], true)) {
            $this->visible = [$switch->name, true];
        }

        return $this;
    }

    private function max(int $max): self
    {
        $this->max = $max;

        return $this;
    }

    /** @return array<string, string> */
    public function options(): array
    {
        return array_map(__(...), $this->options instanceof Closure ? ($this->options)() : $this->options);
    }

    /**
     * Seçilen kayıt sonradan silindiyse değer formda görünmez ama geri gönderilir ve bölümün bütün kayıtları reddedilirdi.
     * Form böyle değerler olmadan açılır: tek seçim "Seçilmedi" veya varsayılan olur, çoklu seçimden düşer.
     */
    public function known(mixed $value): mixed
    {
        if (blank($value) || ! in_array($this->type, ['select', 'choices', 'repeater'], true)) {
            return $value;
        }

        if ($this->type === 'repeater') {
            foreach ($this->fields as $child) {
                $options = in_array($child->type, ['select', 'choices'], true) ? $child->options() : null;

                foreach ($options === null ? [] : array_keys($value) as $index) {
                    if (array_key_exists($child->name, $value[$index])) {
                        $value[$index][$child->name] = $child->among($value[$index][$child->name], $options);
                    }
                }
            }

            return $value;
        }

        return $this->among($value, $this->options());
    }

    private function among(mixed $value, array $options): mixed
    {
        if ($this->type === 'choices') {
            return array_values(array_filter((array) $value, fn (mixed $item) => isset($options[$item])));
        }

        return match (true) {
            blank($value) || ! is_scalar($value) || isset($options[$value]) => $value,
            isset($options['']) => '',
            isset($options[$this->default]) => $this->default,
            default => (string) array_key_first($options),
        };
    }

    public function mediaParams(): array
    {
        return ['default' => [['name' => 'default', 'ratio' => $this->ratio]]];
    }

    /** Twill "title", "languages", "published" gibi adları kendisi kullanır; ön ek çakışmayı önler. */
    public static function input(string $name): string
    {
        return 'ayar_'.$name;
    }

    /** @param bool $plainName tekrarlı satırlarda ve Form kaydında alanlar kendi adıyla gönderilir */
    public function toTwill(bool $plainName = false): object
    {
        $named = $plainName || in_array($this->type, ['repeater', 'media'], true) ? fn (string $name) => $name : self::input(...);
        $field = match ($this->type) {
            'text' => Input::make()->maxLength($this->max),
            'textarea' => Input::make()->type('textarea')->rows($this->rows)->maxLength($this->max),
            'number' => Input::make()->type('number')->min($this->min)->max($this->max),
            'decimal' => Input::make()->type('number')->step(0.01),
            'secret' => Input::make()->type('password'),
            'select' => Select::make()->options($this->twillOptions()),
            'choices' => Checkboxes::make()->options($this->twillOptions())->columns($this->columns()),
            'toggle' => Checkbox::make(),
            'color' => Color::make(),
            'date' => DatePicker::make()->time24h()->allowClear()->withoutTime(! $this->time)->altFormat($this->time ? 'j F Y H:i' : 'j F Y'),
            'media' => Medias::make()->withoutVideoUrl()->withoutCaption()->max(1),
            'repeater' => ($this->max === null ? InlineRepeater::make() : InlineRepeater::make()->max($this->max))->triggerText($this->trigger === null ? __(':name ekle', ['name' => $this->label]) : __($this->trigger))
                ->titleField($this->titleField)->hideTitlePrefix()
                ->fields(array_map(fn (self $child) => $child->toTwill(true), $this->fields)),
        };

        $field->name($named($this->name))->label(self::safe($this->label));

        if (in_array('required', $this->rules, true)) {
            $field->required();
        }

        if ($this->note !== null) {
            $this->type === 'media' ? $field->fieldNote(self::safe(__($this->note, $this->noteValues))) : $field->note(self::safe(__($this->note, $this->noteValues)));
        }

        // Twill boş değerli seçeneğin adını kapalı listede göstermez.
        if ($this->type === 'select' && isset($this->options()[''])) {
            $field->placeholder($this->options()['']);
        }

        if ($this->placeholder !== null) {
            $field->placeholder(__($this->placeholder));
        }

        if ($this->translatable) {
            $field->translatable();
        }

        // Tekrarlı satırlarda yeni satır varsayılanla açılır; diğer alanlar kayıtlı değeri gösterir.
        if (in_array($this->type, ['select', 'toggle'], true) && $this->default !== null) {
            $field->default($this->default);
        }

        if ($this->visible !== null) {
            $field->connectedTo($named($this->visible[0]), $this->visible[1], ['keepAlive' => true, 'isEqual' => $this->visible[2] ?? true]);
        }

        return $field;
    }

    /** Twill çok dilli alan özelliklerini tek tırnaklı betik içine yazar; düz kesme işareti onu bozar. */
    private static function safe(string $text): string
    {
        return str_replace("'", '’', $text);
    }

    private function twillOptions(): Options
    {
        return Options::make(collect($this->options())
            ->map(fn (string $label, string|int $value) => Option::make((string) $value, $label))->values()->all());
    }

    /** @return array<string, list<mixed>> alan yolu => doğrulama kuralları */
    public function validation(string $prefix = ''): array
    {
        $path = $prefix.$this->name;

        $own = match ($this->type) {
            'text', 'textarea' => ['nullable', 'string', 'max:'.$this->max],
            'secret' => ['nullable', 'string', 'max:500'],
            'number' => ['nullable', 'integer', 'between:'.$this->min.','.$this->max],
            'decimal' => ['nullable', 'numeric'],
            'select' => ['nullable', Rule::in(array_map(strval(...), array_keys($this->options())))],
            'choices' => ['nullable', 'array'],
            'toggle' => ['nullable', 'boolean'],
            'color' => ['nullable', 'regex:/^#[0-9a-f]{6}$/i'],
            'date' => ['nullable', 'date'],
            'media' => ['nullable', 'array', 'max:1'],
            'repeater' => ['nullable', 'array', ...($this->max === null ? [] : ['max:'.$this->max])],
        };

        // "required" gibi kurallar "nullable" ile birlikte de çalışır.
        $rules = [($this->translatable ? "$path.*" : $path) => [...$own, ...$this->rules]];

        if ($this->slugOf !== null) {
            $rules[$path][] = 'required_without_all:'.implode(',', array_map(fn (string $locale) => "$prefix$this->slugOf.$locale", array_keys(Languages::available())));
        }

        if ($this->type === 'choices') {
            $rules["$path.*"] = [Rule::in(array_map(strval(...), array_keys($this->options())))];
        }

        if ($this->type === 'media') {
            $rules["$path.*.id"] = ['required', 'integer', Rule::exists(config('twill.medias_table', 'twill_medias'), 'id')];
        }

        foreach ($this->fields as $child) {
            $rules += $child->validation("$path.*.");
        }

        return $rules;
    }

    /** @return array<string, string> doğrulama iletilerindeki alan adları */
    public function attributes(string $prefix = ''): array
    {
        $path = $prefix.$this->name;
        $names = [$path => $this->label, "$path.*" => $this->label];

        foreach ($this->fields as $child) {
            $names += $child->attributes("$path.*.");
        }

        return $names;
    }

    /**
     * İçerik kaydedildikten sonra siteye eklenen dilin metnini varsayılandan tamamlar.
     * Bütün dillerde boş bırakılmış alan boş kalır.
     */
    public function withNewLanguages(mixed $value): mixed
    {
        if ($this->translatable) {
            return is_array($value) && array_filter($value) !== [] ? $value + (array) $this->default : $value;
        }

        if ($this->type !== 'repeater' || $this->matchBy === null || ! is_array($value)) {
            return $value;
        }

        $defaults = collect($this->default)->keyBy($this->matchBy);

        return array_map(function (mixed $row) use ($defaults) {
            $known = is_array($row) ? $defaults->get($row[$this->matchBy] ?? '') : null;

            foreach ($known === null ? [] : $this->fields as $child) {
                if ($child->translatable && is_array($row[$child->name] ?? null) && array_filter($row[$child->name]) !== []) {
                    $row[$child->name] += $known[$child->name] ?? [];
                }
            }

            return $row;
        }, $value);
    }

    /** Formdan veya paketten gelen değeri saklanan tek biçime getirir. */
    public function normalize(mixed $value): mixed
    {
        if ($this->translatable) {
            $values = is_array($value) ? $value : [config('site.default_locale') => $value];

            // Boş bırakılan dil de saklanır; hiç yazılmamış dilden böyle ayrılır (withNewLanguages).
            return array_map(fn (mixed $item) => is_scalar($item) ? trim(str_replace("\r\n", "\n", (string) $item)) : '', $values);
        }

        return match ($this->type) {
            // Varsayılanı olan alan boş bırakılırsa varsayılanına döner; yönetici doldurmak zorunda kalmaz.
            'text', 'textarea' => is_scalar($value) && trim((string) $value) !== '' ? trim(str_replace("\r\n", "\n", (string) $value)) : $this->default,
            'number' => is_numeric($value) ? (int) $value : $this->default,
            'decimal' => is_numeric($value) ? $value + 0 : $this->default,
            'select' => is_scalar($value) && (string) $value !== '' ? (string) $value : $this->default,
            'toggle' => filter_var($value, FILTER_VALIDATE_BOOL),
            // Boş bırakılan renk temanın rengine döner; sayfa hiçbir zaman renksiz kalmaz.
            'color' => is_string($value) && $value !== '' ? strtolower($value) : $this->default,
            'date' => is_string($value) && $value !== '' ? $value : null,
            'choices' => is_array($value) ? array_values(array_unique(array_map(strval(...), array_filter($value, 'is_scalar')))) : [],
            'secret' => is_numeric($value) ? (int) $value : null,
            'media' => array_map(fn (array $media) => [
                'id' => (int) ($media['id'] ?? 0),
                'crops' => array_map(fn (array $crop) => ['name' => 'default'] + array_map(
                    fn (mixed $number) => $number === null ? null : (int) $number,
                    array_intersect_key($crop, ['x' => 1, 'y' => 1, 'width' => 1, 'height' => 1]),
                ), array_intersect_key($media['crops'] ?? [], ['default' => 1])),
                'metadatas' => ['custom' => ($media['metadatas']['custom'] ?? []) + ['altText' => null, 'caption' => null, 'video' => null]],
            ], array_values(is_array($value) ? $value : [])),
            'repeater' => $this->withSlugs(array_map(fn (array $row) => ['id' => $row['id'] ?? null] + collect($this->fields)->mapWithKeys(
                fn (self $child) => [$child->name => $child->normalize($row[$child->name] ?? null)],
            )->all(), array_values(array_filter(is_array($value) ? $value : [], 'is_array')))),
        };
    }

    /** @param list<array<string, mixed>> $rows */
    private function withSlugs(array $rows): array
    {
        foreach (array_filter($this->fields, fn (self $child) => $child->slugOf !== null) as $child) {
            $taken = array_filter(array_column($rows, $child->name));

            foreach ($rows as $index => $row) {
                $source = collect((array) $row[$child->slugOf])->first(fn (mixed $text) => filled($text));

                if (filled($row[$child->name]) || $source === null) {
                    continue;
                }

                $base = trim(substr(Str::slug($source), 0, $child->max - 3), '-') ?: 'grup';

                for ($slug = $base, $number = 2; in_array($slug, $taken, true); $number++) {
                    $slug = "$base-$number";
                }

                $taken[] = $rows[$index][$child->name] = $slug;
            }
        }

        return $rows;
    }

    /** Yayın özetinde ve sürüm karşılaştırmasında görünen metin. */
    public function describe(mixed $value): string
    {
        if ($this->translatable) {
            $parts = array_filter(array_intersect_key((array) $value, array_flip(app(Site::class)->locales())));

            return $parts === [] ? __('boş') : implode("\n", count($parts) === 1
                ? $parts
                : array_map(fn (string $text, string $locale) => strtoupper($locale).': '.$text, $parts, array_keys($parts)));
        }

        if ($this->type === 'toggle') {
            return $value ? __('açık') : __('kapalı');
        }

        if (blank($value)) {
            return $this->type === 'choices' || $this->type === 'repeater' ? __('yok') : __('boş');
        }

        return match ($this->type) {
            'select' => $this->options()[$value] ?? (string) $value,
            'choices' => implode(', ', array_map(fn (string $item) => $this->options()[$item] ?? $item, $value)),
            'date' => SiteTime::local($value)?->translatedFormat('j F Y H:i') ?? __('boş'),
            'media' => __('görsel no :id', ['id' => $value[0]['id']]),
            'secret' => __('kayıtlı (:mask)', ['mask' => Secrets::mask($value)]),
            'repeater' => implode("\n", array_map($this->describeRow(...), $value)),
            default => (string) $value,
        };
    }

    private function describeRow(array $row): string
    {
        return collect($this->fields)
            ->reject(fn (self $child) => $child->type === 'toggle' ? ! $row[$child->name] : blank($row[$child->name] ?? null))
            ->map(fn (self $child) => $child->type === 'toggle' ? mb_strtolower($child->label) : str_replace("\n", ' / ', $child->describe($row[$child->name])))
            ->implode(', ');
    }
}
