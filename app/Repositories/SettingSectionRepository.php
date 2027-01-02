<?php

namespace App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\SettingSection;
use App\Settings\Field;
use App\Settings\Section;

/** Ayar içeriğini Twill formunun beklediği biçime çevirir ve görsellerini Twill modeliyle bağlar. */
class SettingSectionRepository extends ModuleRepository
{
    use HandleJsonRepeaters;
    use HandleMedias;

    protected $jsonRepeaters = [];

    public function __construct(SettingSection $model)
    {
        $this->model = $model;
    }

    /** Kaydetmeden, verilen içeriğin görsellerini taşıyan model. */
    public function withMedias(Section $section, array $content): SettingSection
    {
        $this->model = (new SettingSection)->usingSection($section);
        $record = (new SettingSection)->usingSection($section);

        return $this->hydrateHandleMedias($record, ['medias' => $this->medias($section, $content)]);
    }

    public function formFields(Section $section, array $content): array
    {
        $fields = ['medias' => $this->withMedias($section, $content)->medias->isEmpty()
            ? null
            : $this->getFormFieldsHandleMedias($this->withMedias($section, $content), [])['medias']];

        $start = 1;

        foreach ($section->fields() as $name => $field) {
            $value = $field->known($content[$name] ?? null);

            if ($field->type === 'repeater') {
                $start += 1000;
                $rows = array_map(fn (array $row, int $index) => array_filter(
                    // Twill bütün satırları tek listede tutar; aynı numara iki satırı birbirine yazar.
                    ['id' => $start + $index] + $this->withEveryLocale($field, $section->describeRow($name, $row)),
                    fn (mixed $item) => $item !== null,
                ), $value ?? [], array_keys($value ?? []));
                $fields = $this->getJsonRepeater($fields, $name, $rows);
            } elseif ($field->translatable) {
                $fields['translations'][Field::input($name)] = $value ?? [];
            } elseif (! in_array($field->type, ['media', 'secret'], true)) {
                $fields[Field::input($name)] = $value;
            }
        }

        return $fields;
    }

    /** Boş çok dilli değer betiğe [] olarak gider; panel de ona yazılan metni kaydederken düşürür. */
    private function withEveryLocale(Field $repeater, array $row): array
    {
        $empty = array_fill_keys(config('translatable.locales'), '');

        foreach ($repeater->fields as $field) {
            if ($field->translatable) {
                $row[$field->name] = array_replace($empty, $row[$field->name] ?? []);
            }
        }

        return $row;
    }

    /** Yayında ve taslakta kullanılan görseller kütüphaneden silinemez. */
    public function protectMedias(Section $section, SettingSection $record): void
    {
        $this->model = (new SettingSection)->usingSection($section);

        $rows = $this->withMedias($section, $record->live ?? [])->medias
            ->concat($this->withMedias($section, $record->draft ?? [])->medias)
            ->map(fn ($media) => ['media_id' => $media->id, 'role' => $media->pivot->role]);

        $record->medias()->detach();

        foreach ($rows->unique() as $row) {
            $record->medias()->attach($row['media_id'], [
                'role' => $row['role'], 'crop' => 'default', 'ratio' => 'default', 'metadatas' => '{}',
                'locale' => config('app.locale'),
            ]);
        }
    }

    private function medias(Section $section, array $content): array
    {
        return collect($section->fields())->where('type', 'media')
            ->map(fn ($field) => $content[$field->name] ?? [])->filter()->all();
    }
}
