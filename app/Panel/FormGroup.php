<?php

namespace App\Panel;

use A17\Twill\Services\Forms\BladePartial;
use A17\Twill\Services\Forms\Fieldset;
use App\Settings\Field;

/**
 * Panel formunun bir bölümü. Ekranda sekme olur (twill.js); başındaki şema ve açıklama,
 * alanların sitede nerede göründüğünü söyler.
 */
class FormGroup
{
    /**
     * @param  list<Field>  $fields
     * @param  array{string, string}|null  $place  şemada boyanacak yerler ve açıklama
     * @param  bool  $plainNames  ayar bölümünde değil, kendi tablosu olan kayıtta
     */
    public static function make(string $title, array $fields, ?array $place = null, bool $plainNames = false): Fieldset
    {
        // Bölüm bir aç/kapa anahtarıyla başlıyorsa kalan alanlar ancak o açıkken görünür.
        if ($fields[0]->type === 'toggle' && preg_match('/(^|_)enabled(_\d+)?$|^maintenance$/', $fields[0]->name)) {
            array_map(fn (Field $field) => $field->within($fields[0]), $fields);
        }

        $name = fn (Field $field) => $plainNames || in_array($field->type, ['repeater', 'media'], true) ? $field->name : Field::input($field->name);
        $intro = BladePartial::make()->view('panel.group')->withAdditionalParams([
            'zones' => explode(' ', $place[0] ?? ''),
            'text' => __($place[1] ?? ''),
            'names' => array_map($name, $fields),
            'short' => array_map($name, array_values(array_filter($fields, fn (Field $field) => $field->isShort()))),
            'rows' => collect($fields)->flatMap(fn (Field $field) => array_filter($field->fields, fn (Field $child) => $child->isShort()))->pluck('name')->unique()->values()->all(),
        ]);

        return Fieldset::make()->title(__($title))->id(str($title)->slug()->value())
            ->fields([$intro, ...array_map(fn (Field $field) => $field->toTwill($plainNames), $fields)]);
    }
}
