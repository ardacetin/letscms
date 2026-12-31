<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Model;
use App\Enums\FormFieldType;
use App\Panel\TracksEdits;

/** Panelden kurulan form. Gönderilen yanıtlar saklanmaz; yalnızca alıcılara e-postayla gider. */
class Form extends Model
{
    use HasRevisions;
    use TracksEdits;

    public const TEXTS = ['heading', 'intro', 'button', 'success', 'error', 'subject'];

    protected $fillable = ['published', 'title', 'fields', 'texts', 'recipients'];

    protected $casts = ['fields' => 'array', 'texts' => 'array'];

    /** Yazılmamış metinlerin yerine dil dosyasındaki karşılığı geçer. */
    public function text(string $name): string
    {
        return trim((string) ($this->texts[$name][app()->getLocale()] ?? '')) ?: ($name === 'intro' ? '' : __("site.contact.$name"));
    }

    /**
     * Geçerli dilde gösterilecek alanlar. "name" sıradan üretilir; panelde yazılan metin HTML adına dönüşmez.
     *
     * @return list<array{name: string, type: FormFieldType, label: string, help: string, required: bool, max: int, options: list<string>}>
     */
    public function inputs(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $default = config('site.default_locale');

        return collect($this->fields ?? [])->values()->map(function (array $field, int $index) use ($locale, $default) {
            $type = FormFieldType::tryFrom($field['type'] ?? '') ?? FormFieldType::Text;
            $label = ($field['label'][$locale] ?? '') ?: self::knownLabel((string) ($field['label'][$default] ?? ''), $default, $locale);
            $options = ($field['choices'][$locale] ?? '') ?: ($field['choices'][$default] ?? '');

            return [
                'name' => 'alan_'.($index + 1),
                'type' => $type,
                'label' => (string) $label,
                'help' => (string) ($field['help'][$locale] ?? ''),
                'required' => (bool) ($field['required'] ?? false),
                'max' => min((int) ($field['max'] ?? 0) ?: $type->maxLength(), $type->maxLength()),
                'options' => collect(preg_split('/\R/u', (string) $options))->map(trim(...))->filter()->unique()->values()->all(),
            ];
        })->filter(fn (array $input) => $input['label'] !== '')->values()->all();
    }

    /** Çevrilmemiş alan adı, hazır adlardan biriyse ("Ad soyad" gibi) geçerli dildeki karşılığıdır; değilse varsayılan dilde kalır. */
    private static function knownLabel(string $label, string $from, string $to): string
    {
        foreach (['name', 'email', 'phone', 'message', 'address'] as $key) {
            if ($label === trans("site.contact.$key", [], $from)) {
                return trans("site.contact.$key", [], $to);
            }
        }

        return $label;
    }

    /** @return list<string> */
    public function recipientList(): array
    {
        return self::splitRecipients((string) $this->recipients);
    }

    /** @return list<string> */
    public static function splitRecipients(string $recipients): array
    {
        return array_values(array_unique(preg_split('/[\s,;]+/', $recipients, -1, PREG_SPLIT_NO_EMPTY)));
    }
}
