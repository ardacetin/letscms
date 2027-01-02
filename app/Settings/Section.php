<?php

namespace App\Settings;

use A17\Twill\Services\Forms\Form;
use App\Enums\PanelArea;
use App\Panel\FormGroup;
use Illuminate\Support\Facades\Validator;

/**
 * Panelde tek başına taslağı, önizlemesi, yayını ve geçmişi olan ayar bölümü.
 *
 * Yeni bölüm: bu sınıfı genişletin ve SectionRegistry listesine ekleyin. Form,
 * doğrulama, taslak, yayın özeti, geri alma, yetki ve ayar paketi hazır gelir.
 */
abstract class Section
{
    /** @var array<string, Field>|null */
    private ?array $fields = null;

    abstract public function key(): string;

    abstract public function title(): string;

    abstract public function area(): PanelArea;

    /** Tekrarlı satırın paneldeki kapalı görünümü için eklenen alanlar. Kaydedilmez. */
    public function describeRow(string $repeater, array $row): array
    {
        return $row;
    }

    /** Bölümün başında görünen açıklama. */
    abstract public function description(): string;

    /** @return array<string, list<Field>> form bölümü başlığı => alanlar */
    abstract protected function groups(): array;

    /**
     * Form sekmesinin başındaki şema ve açıklama: bu alanlar sitede nerede görünür?
     *
     * @return array<string, array{string, string}> grup başlığı => [şemada boyanacak yerler, açıklama]
     */
    protected function places(): array
    {
        return [];
    }

    /** İlk kurulumda alan varsayılanlarının yerine geçen, siteye ait değerler. */
    protected function siteDefaults(): array
    {
        return [];
    }

    /**
     * Doğrulamadan geçen ama yayımlanmaması gereken durumlar. $all diğer bölümlerin
     * birlikte yayımlanacak hâlini verir.
     *
     * @param  array<string, mixed>  $content
     * @param  callable(string): array  $all
     * @return list<Problem>
     */
    public function problems(array $content, callable $all): array
    {
        return [];
    }

    /** Yayını durdurmayan hatırlatmalar. @return list<string> */
    public function notices(array $content, callable $all): array
    {
        return [];
    }

    /** Yayımlanınca geri alınamayacak biçimde veri siliniyor mu? Yönetici önce uyarıyı görür. */
    public function destroysData(array $content): bool
    {
        return false;
    }

    /** Yayımlandıktan sonra işi tamamlamak için gidilecek ekran; gerekmiyorsa null. */
    public function nextScreen(): ?string
    {
        return null;
    }

    /** Taslağa yazılmadan önce son düzeltme: birlikte değişmesi gereken alanlar. */
    public function protect(array $previous, array $content): array
    {
        return $content;
    }

    /** Yalnızca yöneticinin elle doldurabileceği ek kurallar. */
    protected function extraRules(array $payload): array
    {
        return [];
    }

    /** @return array<string, Field> */
    public function fields(): array
    {
        return $this->fields ??= collect($this->groups())->flatten(1)->keyBy('name')->all();
    }

    /** @return array<string, mixed> */
    public function defaults(): array
    {
        $site = $this->siteDefaults();

        return array_map(fn (Field $field) => $field->normalize($site[$field->name] ?? $field->default), $this->fields());
    }

    /** Sonradan eklenen alan eski içerikte yoksa varsayılanıyla tamamlanır; tanımsız alan atılır. */
    public function complete(?array $content): array
    {
        $content ??= [];

        return array_replace($this->defaults(), array_map(
            fn (Field $field) => $field->withNewLanguages($content[$field->name]),
            array_intersect_key($this->fields(), $content),
        ));
    }

    /** Kaydedilecek içerik: her alan kendi saklama biçiminde. */
    public function normalized(array $content): array
    {
        $content = $this->complete($content);

        return array_map(fn (Field $field) => $field->normalize($content[$field->name]), $this->fields());
    }

    public function form(): Form
    {
        $form = Form::make();
        $places = $this->places();

        foreach ($this->groups() as $title => $fields) {
            $form->addFieldset(FormGroup::make($title, $fields, $places[$title] ?? null));
        }

        return $form;
    }

    /**
     * Form gönderimini doğrular ve saklanan biçime getirir. Gizli alanlar burada işlenmez.
     *
     * @param  array<string, mixed>  $current  koşulu sağlanmadığı için formda görünmeyen alanların değeri buradan korunur
     */
    public function validated(array $payload, array $current = []): array
    {
        // Twill tekrarlı satırları "repeaters", görselleri "medias" altında gönderir.
        $input = [];

        foreach ($this->fields() as $name => $field) {
            $input[$name] = match ($field->type) {
                'repeater' => $payload['repeaters'][$name] ?? [],
                'media' => $payload['medias'][$name] ?? [],
                'secret' => $payload[Field::input($name)] ?? null,
                default => array_key_exists(Field::input($name), $payload) ? $payload[Field::input($name)] : ($current[$name] ?? null),
            };
        }

        $this->validator($input)->validate();

        return array_map(fn (Field $field) => $field->normalize($input[$field->name]), $this->fields());
    }

    public function validator(array $input): \Illuminate\Validation\Validator
    {
        $rules = $names = [];

        foreach ($this->fields() as $name => $field) {
            // Panel, satır hatasını "repeaters.ad.sıra.alan" adıyla ilgili alana taşır.
            $prefix = $field->type === 'repeater' ? 'repeaters.' : '';
            $rules += $field->validation($prefix);
            $names += $field->attributes($prefix);

            if ($prefix !== '') {
                $input['repeaters'][$name] = $input[$name] ?? [];
            }
        }

        // Laravel, "a.*.b" kuralını yalnızca kendisinden önce yazılmış "a.0.b" ile birleştirir.
        $extra = collect($this->extraRules($input))->map(fn (array $own, string $name) => [...($rules[$name] ?? []), ...$own])->all();

        return Validator::make($input, $extra + $rules, [], $names);
    }

    /**
     * İki içerik arasındaki farklar, Türkçe alan adlarıyla.
     *
     * @return list<array{field: string, label: string, from: string, to: string}>
     */
    public function changes(array $from, array $to): array
    {
        $changes = [];

        foreach ($this->fields() as $name => $field) {
            [$old, $new] = [$from[$name] ?? null, $to[$name] ?? null];

            if ($this->comparable($field, $old) === $this->comparable($field, $new)) {
                continue;
            }

            $changes[] = ['field' => $name, 'label' => $field->label, 'from' => $field->describe($old), 'to' => $field->describe($new)];
        }

        return $changes;
    }

    /** MySQL JSON anahtar sırasını değiştirir; satır kimliği de panelde her açılışta yenilenebilir. */
    private function comparable(Field $field, mixed $value): string
    {
        $value = $field->type === 'secret' ? $value : $field->normalize($value);

        if ($field->translatable) {
            $value = array_filter($value);
        }

        if ($field->type === 'repeater') {
            $value = array_map(fn (array $row) => array_map(fn (mixed $item) => is_array($item) ? array_filter($item) : $item, array_diff_key($row, ['id' => 1])), $value);
        }

        return json_encode(is_array($value) ? self::sorted($value) : $value);
    }

    private static function sorted(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn (mixed $item) => is_array($item) ? self::sorted($item) : $item, $value);
    }
}
