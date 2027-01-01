<?php

namespace App\Entries;

use App\Enums\EntryFieldType as Kind;
use App\Models\Entry;
use App\Support\Document;
use App\Support\ExternalUrl;
use App\Support\Picture;
use App\Support\RichText;
use App\Support\SiteTime;
use App\Support\VideoUrl;
use App\Tools\Consent;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Kaydın özel alanlarını, geçerli dilde ziyaretçiye gösterilecek hâle getirir. */
final class EntryView
{
    private function __construct(private readonly Entry $entry, private readonly EntryForm $form) {}

    public static function of(Entry $entry): self
    {
        return new self($entry, app(EntryForm::class));
    }

    /** @return list<EntryField> */
    private function fields(): array
    {
        return array_filter($this->entry->type?->definition()->fields ?? [], fn (EntryField $field) => ! $field->is('hide'));
    }

    /**
     * Kısa değerler: ad ve değer satırları.
     *
     * @return list<array{label: string, values: list<array{text: string, href: ?string}>}>
     */
    public function facts(bool $card = false): array
    {
        $facts = [];

        foreach ($this->fields() as $field) {
            if ($field->type->isFact() && (! $card || $field->is('card')) && $values = $this->values($field, $this->entry->data[$field->name] ?? null)) {
                $facts[] = ['label' => $field->label(), 'values' => $values];
            }
        }

        return $facts;
    }

    /**
     * Uzun alanlar paneldeki sırayla. Ardışık metinler tek bantta, görsel ve galeriler tam genişlikte durur.
     *
     * @return list<array{wide: bool, items: list<array<string, mixed>>}>
     */
    public function bands(): array
    {
        $bands = [];

        foreach ($this->fields() as $field) {
            $section = $field->type->isFact() ? null : $this->section($field);

            if ($section === null) {
                continue;
            }

            $wide = in_array($field->type, [Kind::Image, Kind::Gallery], true);
            $last = array_key_last($bands);

            if ($wide || $last === null || $bands[$last]['wide']) {
                $bands[] = ['wide' => $wide, 'items' => [$section]];
            } else {
                $bands[$last]['items'][] = $section;
            }
        }

        // Altında içerik kalmayan ara başlık görünmez.
        $bands = array_map(fn (array $band) => ['items' => array_values(array_filter($band['items'], fn (array $item, int $index) => $item['kind'] !== 'heading' || (isset($band['items'][$index + 1]) && $band['items'][$index + 1]['kind'] !== 'heading'), ARRAY_FILTER_USE_BOTH))] + $band, $bands);

        return array_values(array_filter($bands, fn (array $band) => $band['items'] !== []));
    }

    /** @return array<string, mixed>|null */
    private function section(EntryField $field): ?array
    {
        $value = $this->form->normalize($field, $this->entry->data[$field->name] ?? null);
        $kind = ['kind' => $field->type->name, 'label' => $field->label()];

        switch ($field->type) {
            case Kind::Heading:
                return ['kind' => 'heading', 'text' => $field->help()] + $kind;
            case Kind::RichText:
                $html = RichText::render($this->translated($value));

                return $html->toHtml() === '' ? null : ['kind' => 'html', 'html' => $html] + $kind;
            case Kind::LongText:
                $text = $this->translated($value);

                return $text === '' ? null : ['kind' => 'text', 'paragraphs' => preg_split('/\n\s*\n/', $text)] + $kind;
            case Kind::Image:
            case Kind::Gallery:
                $pictures = Picture::all($this->entry, $field->name, [480, 960, 1920]);

                return $pictures === [] ? null : ['kind' => $field->type === Kind::Image ? 'picture' : 'gallery', 'pictures' => $pictures] + $kind;
            case Kind::Document:
                $file = Document::for($this->entry, $field->name);

                return $file === null ? null : ['kind' => 'document', 'file' => $file] + $kind;
            case Kind::Video:
                $id = VideoUrl::id($value);

                return $id === null ? null : ['kind' => 'video', 'video' => $id, 'consent' => app(Consent::class)->embed('youtube')] + $kind;
            case Kind::Relation:
                return $this->related($field, (array) $value, $kind);
            case Kind::Group:
                $rows = array_values(array_filter(array_map(fn (array $row) => $this->row($field, $row), (array) $value)));

                return $rows === [] ? null : ['kind' => 'group', 'rows' => $rows] + $kind;
            default:
                return null;
        }
    }

    /** @return list<array{label: string, values: list<array{text: string, href: ?string}>}> */
    private function row(EntryField $field, array $row): array
    {
        $cells = [];

        foreach ($field->children as $child) {
            if (! $child->is('hide') && $values = $this->values($child, $row[$child->name] ?? null)) {
                $cells[] = ['label' => $child->label(), 'values' => $values];
            }
        }

        return $cells;
    }

    /** Seçilen sırayla, geçerli dilde yayında olan kayıtlar. */
    private function related(EntryField $field, array $ids, array $section): ?array
    {
        $type = app(Types::class)->find($field->related());

        if ($type === null || $ids === []) {
            return null;
        }

        $entries = Entry::query()->where('type_id', $type->id)->published()->visible()->withActiveTranslations()->with(['slugs', 'medias', 'translations'])
            ->findMany($ids)->sortBy(fn (Entry $entry) => array_search($entry->id, $ids, true));

        return $entries->isEmpty() ? null : ['kind' => 'related', 'cards' => EntryCard::list($entries, $type)] + $section;
    }

    /** @return list<array{text: string, href: ?string}> */
    private function values(EntryField $field, mixed $value): array
    {
        $value = $this->form->normalize($field, $value);

        if ($value === null) {
            return [];
        }

        $texts = match ($field->type) {
            Kind::Text, Kind::LongText => [[$this->translated($value), null]],
            Kind::Number => [[self::number($value).($field->unit() === '' ? '' : ' '.$field->unit()), null]],
            Kind::Date => [[Carbon::parse($value)->translatedFormat('j F Y'), null]],
            Kind::Moment => [[SiteTime::local($value)?->translatedFormat('j F Y, H:i') ?? '', null]],
            Kind::Select => [[$field->option($value), null]],
            Kind::Choices => array_map(fn (string $choice) => [$field->option($choice), null], $value),
            Kind::Toggle => [[__('site.entry.yes'), null]],
            Kind::Link => [[self::host($value), ExternalUrl::clean($value)]],
            Kind::Email => [[$value, ExternalUrl::clean('mailto:'.$value)]],
            Kind::Phone => [[$value, ExternalUrl::clean('tel:'.preg_replace('/[^+0-9]/', '', $value))]],
            default => [],
        };

        return array_values(array_map(fn (array $pair) => ['text' => $pair[0], 'href' => $pair[1]], array_filter($texts, fn (array $pair) => $pair[0] !== '')));
    }

    /** Panel listesindeki ve arama metnindeki karşılığı. */
    public function plain(EntryField $field): string
    {
        return implode(', ', array_column($this->values($field, $this->entry->data[$field->name] ?? null), 'text'));
    }

    /** Kapak seçilmemişse listede ilk görsel alanı kullanılır. */
    public function firstPicture(): ?array
    {
        foreach ($this->fields() as $field) {
            if (in_array($field->type, [Kind::Image, Kind::Gallery], true) && $picture = Picture::for($this->entry, $field->name, [400, 640, 960])) {
                return $picture;
            }
        }

        return null;
    }

    /** Arama metni: ziyaretçinin gördüğü bütün yazılı değerler. @return list<string> */
    public function searchable(): array
    {
        $texts = array_map(fn (array $fact) => implode(' ', array_column($fact['values'], 'text')), $this->facts());

        foreach ($this->fields() as $field) {
            $value = $this->form->normalize($field, $this->entry->data[$field->name] ?? null);
            $texts[] = match ($field->type) {
                Kind::RichText, Kind::LongText => $this->translated($value),
                Kind::Group => implode(' ', array_map(fn (array $row) => implode(' ', array_map(fn (array $cell) => implode(' ', array_column($cell['values'], 'text')), $this->row($field, $row))), (array) $value)),
                default => '',
            };
        }

        return [...array_filter($texts), ...$this->entry->categories()->map->name()->all()];
    }

    private function translated(mixed $value): string
    {
        return (string) (is_array($value) ? (($value[app()->getLocale()] ?? '') ?: ($value[config('site.default_locale')] ?? '')) : $value);
    }

    private static function number(int|float $value): string
    {
        $comma = in_array(app()->getLocale(), ['en', 'ar'], true) ? '.' : ',';
        $text = number_format($value, 2, $comma, $comma === ',' ? '.' : ',');

        return preg_replace('/'.preg_quote($comma, '/').'00$/', '', $text);
    }

    private static function host(string $url): string
    {
        return Str::limit(rtrim((string) preg_replace('#^https?://(www\.)?#i', '', $url), '/'), 60);
    }
}
