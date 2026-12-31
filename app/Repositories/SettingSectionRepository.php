<?php

namespace App\Repositories;

use A17\Twill\Repositories\Behaviors\HandleJsonRepeaters;
use A17\Twill\Repositories\Behaviors\HandleMedias;
use A17\Twill\Repositories\ModuleRepository;
use App\Models\SettingSection;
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

        foreach ($section->fields() as $name => $field) {
            $value = $content[$name] ?? null;

            if ($field->type === 'repeater') {
                $rows = array_map(fn (array $row, int $index) => array_filter(
                    ['id' => $index + 1] + $row,
                    fn (mixed $item) => $item !== null,
                ), $value ?? [], array_keys($value ?? []));
                $fields = $this->getJsonRepeater($fields, $name, $rows);
            } elseif ($field->translatable) {
                $fields['translations'][$name] = $value ?? [];
            } elseif (! in_array($field->type, ['media', 'secret'], true)) {
                $fields[$name] = $value;
            }
        }

        return $fields;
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
