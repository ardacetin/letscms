<?php

namespace App\WordPress;

use App\Models\Form;
use Illuminate\Support\Str;

/** Contact Form 7 ve WPForms formlarını site formuna çevirir. Diğer form eklentileri formlarını dışa aktarıma yazmaz. */
class FormConverter
{
    public const TYPES = ['wpcf7_contact_form', 'wpforms'];

    private const CF7 = [
        'text' => 'metin', 'email' => 'eposta', 'tel' => 'telefon', 'url' => 'web', 'textarea' => 'uzun-metin', 'number' => 'sayi', 'range' => 'sayi',
        'date' => 'tarih', 'select' => 'liste', 'checkbox' => 'coklu', 'radio' => 'secim', 'acceptance' => 'onay', 'file' => 'dosya',
    ];

    private const WPFORMS = [
        'text' => 'metin', 'name' => 'ad', 'email' => 'eposta', 'phone' => 'telefon', 'url' => 'web', 'textarea' => 'uzun-metin', 'number' => 'sayi',
        'number-slider' => 'sayi', 'date-time' => 'tarih', 'select' => 'liste', 'checkbox' => 'coklu', 'radio' => 'secim', 'gdpr-checkbox' => 'onay',
        'file-upload' => 'dosya', 'rating' => 'puan', 'address' => 'adres', 'pagebreak' => 'sayfa', 'divider' => 'baslik',
    ];

    /** @return array<string, mixed> FormRepository::create alanları; soru çıkmadıysa boş */
    public function convert(string $type, array $data, string $locale, string $fallbackRecipient): array
    {
        [$fields, $button, $recipient] = $type === 'wpforms' ? $this->wpForms($data) : $this->contactForm7($data);
        $fields = array_slice(array_values(array_filter($fields, fn (array $field) => $field['label'] !== '')), 0, Form::MAX_FIELDS);

        if ($fields === []) {
            return [];
        }

        $recipients = preg_match_all('/[\w.+-]+@[\w-]+\.[\w.-]+\w/', $recipient, $found) ? $found[0] : [$fallbackRecipient];
        $texts = fn (string $text, int $limit) => [$locale => Str::limit($text, $limit, '')];

        return [
            'title' => Str::limit($data['title'] ?: 'Form', 120, ''),
            'recipients' => implode(', ', array_filter($recipients)),
            'repeaters' => ['fields' => array_map(fn (array $field, int $index) => [
                'id' => $index + 1, 'type' => $field['type'], 'label' => $texts($field['label'], 200), 'required' => $field['required'],
            ] + array_filter([
                'help' => ($field['help'] ?? '') === '' ? null : $texts($field['help'], 500),
                'placeholder' => ($field['placeholder'] ?? '') === '' ? null : $texts($field['placeholder'], 120),
                'choices' => ($field['choices'] ?? []) === [] ? null : $texts(implode("\n", $field['choices']), 4000),
            ]), $fields, array_keys($fields))],
        ] + ($button === '' ? [] : ['button' => $texts($button, 40)]);
    }

    /** @return array{list<array>, string, string} */
    private function contactForm7(array $data): array
    {
        $form = ($data['meta']['_form'] ?? '') ?: $data['content'];
        $form = (string) preg_replace('/\[acceptance(\*?)\s+([\w-]+)([^\]]*)\](.*?)\[\/acceptance\]/s', '[acceptance$1 $2 "$4"$3]', $form);
        $fields = [];
        $button = '';
        $position = 0;
        preg_match_all('/\[([a-z]+)(\*?)(?:\s+([^\[\]]*))?\]/', $form, $tags, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);

        foreach ($tags as $tag) {
            [$kind, $options] = [$tag[1][0], $tag[3][0] ?? ''];
            $before = Export::plain((string) Str::of(substr($form, $position, $tag[0][1] - $position))->replaceMatches('/<(br|\/p|\/label|\/div|\/h\d)\b[^>]*>/i', "\u{1}")->rtrim("\u{1} \r\n")->afterLast("\u{1}"));
            $position = $tag[0][1] + strlen($tag[0][0]);
            preg_match_all('/"([^"]*)"|\'([^\']*)\'/', $options, $quoted);
            $values = array_values(array_filter(array_map(fn (string $double, string $single) => Export::plain($double.$single), $quoted[1], $quoted[2]), filled(...)));
            $name = (string) strtok(trim($options), " \t\n");

            if ($kind === 'submit') {
                $button = $values[0] ?? '';
            }

            if (! isset(self::CF7[$kind])) {
                continue;
            }

            $type = self::CF7[$kind];
            $hasChoices = in_array($type, ['liste', 'coklu', 'secim'], true);

            if ($type === 'liste' && preg_match('/\smultiple\b/', $options)) {
                $type = 'coklu';
            } elseif ($type === 'metin' && preg_match('/^(your-)?(full-?)?name$|^(ad|isim|ad-?soyad|adiniz)\b/i', $name)) {
                $type = 'ad';
            }

            $placeholder = ! $hasChoices && preg_match('/\b(placeholder|watermark)\b/', $options) ? ($values[0] ?? '') : '';
            $label = $type === 'onay' ? ($values[0] ?? $before) : ($before ?: $placeholder ?: Str::headline($name));
            $fields[] = ['type' => $type, 'label' => rtrim($label, ' :*'), 'required' => $tag[2][0] === '*' || $type === 'onay' && ! str_contains($options, 'optional'),
                'placeholder' => $placeholder === $label ? '' : $placeholder,
                'choices' => $hasChoices ? array_map(fn (string $value) => Str::before($value, '|'), $values) : []];
        }

        return [$fields, $button, (string) ($data['meta']['alici'] ?? '')];
    }

    /** @return array{list<array>, string, string} */
    private function wpForms(array $data): array
    {
        $form = json_decode($data['content'], true) ?: [];
        $fields = [];

        foreach ((array) ($form['fields'] ?? []) as $field) {
            $type = self::WPFORMS[$field['type'] ?? ''] ?? null;

            // İlk ve son sayfa sonu yalnızca çerçevedir.
            if ($type === null || $type === 'sayfa' && in_array($field['position'] ?? '', ['top', 'bottom'], true)) {
                continue;
            }

            $choices = array_values(array_filter(array_map(fn (mixed $choice) => Export::plain((string) ($choice['label'] ?? '')), (array) ($field['choices'] ?? []))));
            $fields[] = [
                'type' => $type,
                'label' => $type === 'onay' ? ($choices[0] ?? Export::plain($field['label'] ?? '')) : (Export::plain((string) ($field['label'] ?? $field['title'] ?? '')) ?: ($type === 'sayfa' ? '…' : '')),
                'required' => (string) ($field['required'] ?? '') === '1',
                'help' => Export::plain((string) ($field['description'] ?? '')),
                'placeholder' => Export::plain((string) ($field['placeholder'] ?? '')),
                'choices' => in_array($type, ['liste', 'coklu', 'secim'], true) ? $choices : [],
            ];
        }

        $notification = collect($form['settings']['notifications'] ?? [])->first();

        return [$fields, Export::plain((string) ($form['settings']['submit_text'] ?? '')), (string) ($notification['email'] ?? '')];
    }
}
