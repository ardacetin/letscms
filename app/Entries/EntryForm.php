<?php

namespace App\Entries;

use A17\Twill\Services\Forms\BladePartial;
use A17\Twill\Services\Forms\Fields\Files;
use A17\Twill\Services\Forms\Fields\Medias;
use A17\Twill\Services\Forms\Fields\MultiSelect;
use A17\Twill\Services\Forms\Fields\Wysiwyg;
use A17\Twill\Services\Forms\InlineRepeater;
use A17\Twill\Services\Forms\Option;
use A17\Twill\Services\Forms\Options;
use App\Enums\EntryFieldType as Kind;
use App\Models\Type;
use App\Settings\Field;
use App\Support\ExternalUrl;
use App\Support\RichText;
use App\Support\VideoUrl;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Throwable;

/** Özel alanların paneldeki karşılığı, doğrulaması ve saklanan biçimi. */
class EntryForm
{
    private const MAX_ROWS = 50;

    public function __construct(private readonly Types $types) {}

    /** @return list<object> Twill alanları */
    public function fields(Type $type, array $saved = []): array
    {
        $categories = $type->option('categories') ? $this->types->termChoices($type->id) : [];

        return [
            ...($categories === [] ? [] : [$this->multiple('term_ids', __('Kategoriler'), $categories, ids: true)]),
            ...array_map(fn (EntryField $field) => $this->field($field, $saved[$field->name] ?? null), $type->definition()->fields),
        ];
    }

    private function field(EntryField $field, mixed $saved): object
    {
        $label = self::safe($field->label()).($field->unit() === '' ? '' : ' ('.self::safe($field->unit()).')');
        $note = self::safe($field->help());

        $made = match ($field->type) {
            Kind::Heading => BladePartial::make()->view('panel.entry-heading')->withAdditionalParams(['title' => $field->label(), 'text' => $field->help()]),
            Kind::RichText => Wysiwyg::make()->name($field->name)->label($label)->toolbarOptions(RichText::TOOLBAR)->note($note)->translatable(),
            Kind::Image, Kind::Gallery => Medias::make()->name($field->name)->label($label)->withoutVideoUrl()->max($field->type === Kind::Image ? 1 : 60)->fieldNote($note),
            Kind::Document => Files::make()->name($field->name)->label($label)->itemLabel(__('belge seçin'))->max(1)->translatable()->fieldNote($note),
            Kind::Choices => $this->multiple($field->name, $label, $this->choices($field, $saved), $note),
            Kind::Relation => $this->multiple($field->name, $label, $this->types->choices($field->related()), $note, ids: true),
            Kind::Group => InlineRepeater::make()->name($field->name)->label($label)->triggerText(__(':name ekle', ['name' => $label]))->max(self::MAX_ROWS)
                ->hideTitlePrefix()->titleField($field->children[0]->name ?? '')->fields(array_map(fn (EntryField $child) => $this->simple($child, null)->toTwill(true), $field->children)),
            default => $this->simple($field, $saved)->note($note)->toTwill(true),
        };

        if ($field->is('required') && $field->type !== Kind::Heading && method_exists($made, 'required')) {
            $made->required();
        }

        return $made;
    }

    /** Ayar alanlarıyla aynı biçimde çalışan türler. */
    private function simple(EntryField $field, mixed $saved): Field
    {
        $label = self::safe($field->label()).($field->unit() === '' ? '' : ' ('.self::safe($field->unit()).')');

        $made = match ($field->type) {
            Kind::LongText => Field::textarea($field->name, $label, 5000, 4),
            Kind::Number => Field::decimal($field->name, $label),
            Kind::Date => Field::date($field->name, $label, time: false),
            Kind::Moment => Field::date($field->name, $label),
            Kind::Select => Field::select($field->name, $label, ['' => __('Seçilmedi')] + array_combine($this->choices($field, $saved), $this->choices($field, $saved))),
            Kind::Toggle => Field::toggle($field->name, $label),
            Kind::Link, Kind::Video => Field::text($field->name, $label, 500)->placeholder('https://'),
            Kind::Email => Field::text($field->name, $label, 190),
            Kind::Phone => Field::text($field->name, $label, 40),
            default => Field::text($field->name, $label, 250),
        };

        return $field->type->isTranslatable() ? $made->translatable() : $made;
    }

    /** @param bool $ids kayıt numaraları sayı, yazılı seçenekler ("2024" de olsa) metin olarak saklanır */
    private function multiple(string $name, string $label, array $choices, string $note = '', bool $ids = false): MultiSelect
    {
        return MultiSelect::make()->name($name)->label($label)->note($note)->searchable(count($choices) > 8)->unpack(count($choices) <= 8)->columns(2)
            ->options(Options::make(collect($choices)->map(fn (string $text, int|string $value) => Option::make($ids ? (int) $value : (string) $value, $text))->values()->all()));
    }

    /** Listeden silinmiş ama kayıtta duran seçenek kaybolmaz. @return array<string, string> */
    private function choices(EntryField $field, mixed $saved): array
    {
        $options = array_unique([...$field->options(), ...array_filter(array_map(strval(...), array_filter((array) $saved, is_scalar(...))))]);

        return array_combine($options, $options);
    }

    /** @return array<string, list<mixed>> alan yolu => kurallar */
    public function rules(Type $type, array $saved = []): array
    {
        $rules = ['term_ids' => ['nullable', 'array'], 'term_ids.*' => [Rule::exists('terms', 'id')->where('type_id', $type->id)]];

        foreach ($type->definition()->fields as $field) {
            $rules += $this->rulesFor($field, $field->name, $saved[$field->name] ?? null);
        }

        return $rules;
    }

    private function rulesFor(EntryField $field, string $path, mixed $saved): array
    {
        $need = $field->is('required') ? 'required' : 'nullable';
        $default = config('site.default_locale');

        return match ($field->type) {
            Kind::Heading => [],
            Kind::Text, Kind::LongText, Kind::RichText => [
                "$path.$default" => [$need], "$path.*" => ['nullable', 'string', 'max:'.match ($field->type) {
                    Kind::Text => 250, Kind::LongText => 5000, default => 100000
                }],
            ],
            Kind::Number => [$path => [$need, 'numeric', 'between:-999999999999,999999999999']],
            Kind::Date, Kind::Moment => [$path => [$need, 'date']],
            Kind::Select => [$path => [$need, Rule::in(array_keys($this->choices($field, $saved)))]],
            Kind::Choices => [$path => [$need, 'array'], "$path.*" => [Rule::in(array_keys($this->choices($field, $saved)))]],
            Kind::Toggle => [$path => $field->is('required') ? ['accepted'] : ['nullable', 'boolean']],
            Kind::Link => [$path => [$need, 'string', 'max:500', self::check(fn (string $value) => preg_match('#^https?://#i', $value) && ExternalUrl::clean($value) !== null, 'Adres https:// ile başlamalı.')]],
            Kind::Video => [$path => [$need, 'string', 'max:500', self::check(fn (string $value) => VideoUrl::id($value) !== null, 'YouTube video adresi yazın, ör. https://www.youtube.com/watch?v=...')]],
            Kind::Email => [$path => [$need, 'email', 'max:190']],
            Kind::Phone => [$path => [$need, 'string', 'max:40', 'regex:/^[+0-9][0-9 ()\/.-]{2,}$/']],
            Kind::Relation => [$path => [$need, 'array', 'max:100'], "$path.*" => [Rule::exists('entries', 'id')->where('type_id', $field->related())]],
            Kind::Image, Kind::Gallery => $field->is('required') ? ["medias.$path" => ['required', 'array']] : [],
            Kind::Document => $field->is('required') ? ['medias.'.$path.'['.$default.']' => ['required', 'array']] : [],
            Kind::Group => ["repeaters.$path" => [$need, 'array', 'max:'.self::MAX_ROWS]] + array_merge([], ...array_map(
                fn (EntryField $child) => $this->rulesFor($child, "repeaters.$path.*.$child->name", null), $field->children,
            )),
        };
    }

    /** @return array<string, string> */
    public function attributes(Type $type): array
    {
        $names = ['term_ids' => __('Kategoriler')];

        foreach ($type->definition()->fields as $field) {
            $label = $field->label();
            $names += [$field->name => $label, "$field->name.*" => $label, "medias.$field->name" => $label, "repeaters.$field->name" => $label];

            foreach (getLocales() as $locale) {
                $names["$field->name.$locale"] = $label.' ('.strtoupper($locale).')';
                $names["medias.$field->name[$locale]"] = $label;
            }

            foreach ($field->children as $child) {
                $names["repeaters.$field->name.*.$child->name"] = $names["repeaters.$field->name.*.$child->name.*"] = $child->label();
            }
        }

        return $names;
    }

    private static function check(Closure $valid, string $message): Closure
    {
        return fn (string $attribute, mixed $value, Closure $fail) => is_string($value) && $valid(trim($value)) ? null : $fail(__($message));
    }

    /** Formdan veya API'den gelen değeri saklanan tek biçime getirir. Boş değer null olur. */
    public function normalize(EntryField $field, mixed $value): mixed
    {
        if ($field->type->isTranslatable()) {
            $values = array_map(fn (mixed $text) => is_scalar($text) ? trim(str_replace("\r\n", "\n", (string) $text)) : '', is_array($value) && ! array_is_list($value) ? $value : [config('site.default_locale') => $value]);

            return array_filter($values, fn (string $text) => $text !== '' && ($field->type !== Kind::RichText || trim(strip_tags($text)) !== '')) ?: null;
        }

        // Çevrilen bir alan sonradan tek değerli türe dönüştürülmüş olabilir.
        if (is_array($value) && isset($value[config('site.default_locale')]) && $field->type !== Kind::Group) {
            $value = $value[config('site.default_locale')];
        }

        return match ($field->type) {
            Kind::Number => is_numeric($value) ? $value + 0 : null,
            Kind::Date, Kind::Moment => self::moment($value, $field->type === Kind::Moment),
            Kind::Toggle => filter_var($value, FILTER_VALIDATE_BOOL) ?: null,
            Kind::Choices => array_values(array_unique(array_map(strval(...), array_filter((array) $value, is_scalar(...))))) ?: null,
            Kind::Relation => array_values(array_unique(array_map(intval(...), array_filter((array) $value, is_numeric(...))))) ?: null,
            Kind::Group => $this->rows($field, $value),
            default => is_scalar($value) && trim((string) $value) !== '' ? trim(str_replace("\r\n", "\n", (string) $value)) : null,
        };
    }

    private function rows(EntryField $field, mixed $rows): ?array
    {
        $kept = [];

        foreach (array_values(array_filter((array) $rows, is_array(...))) as $index => $row) {
            $values = array_filter(collect($field->children)->mapWithKeys(fn (EntryField $child) => [$child->name => $this->normalize($child, $row[$child->name] ?? null)])->all(), fn (mixed $value) => $value !== null);

            if ($values !== []) {
                $kept[] = ['id' => $row['id'] ?? $index + 1] + $values;
            }
        }

        return $kept ?: null;
    }

    /** Sıralama metin olarak çalışsın diye tarih tek biçimde durur. Saatsiz tarih gün olarak kalır, saat diliminden etkilenmez. */
    private static function moment(mixed $value, bool $time): ?string
    {
        try {
            if (! is_string($value) || trim($value) === '') {
                return null;
            }

            $day = preg_match('/^\d{4}-?\d{2}-?\d{2}$/', trim($value)) === 1;
            $moment = Carbon::parse(trim($value), config($day ? 'site.timezone' : 'app.timezone'));

            return $time ? $moment->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s') : $moment->setTimezone(config('site.timezone'))->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    /** Twill alan özelliklerini tek tırnaklı betik içine yazar; düz kesme işareti onu bozar. */
    private static function safe(string $text): string
    {
        return str_replace("'", '’', $text);
    }
}
