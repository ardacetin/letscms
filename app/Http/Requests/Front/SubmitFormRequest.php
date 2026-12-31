<?php

namespace App\Http\Requests\Front;

use App\Enums\FormFieldType;
use App\Forms\Upload;
use App\Models\Form;
use App\Site\Site;
use App\Support\SiteTime;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Kuralları panelde kurulan formun alanlarından üretir. Koşulu tutmayan soru sorulmamış sayılır. */
class SubmitFormRequest extends FormRequest
{
    /** Bir insanın formu bundan kısa sürede (saniye) doldurup göndermesi beklenmez. */
    private const FASTEST = 2;

    /** @var list<array>|null */
    private ?array $asked = null;

    public function authorize(): bool
    {
        abort_unless((bool) $this->form()->published, 404);
        $this->errorBag = 'form-'.$this->form()->id;

        return true;
    }

    protected function prepareForValidation(): void
    {
        // Hata metinleri formun gösterildiği dilde olsun.
        if (in_array($this->input('locale'), app(Site::class)->locales(), true)) {
            app()->setLocale($this->input('locale'));
        }

        // Koşullar, tarayıcıdaki gibi ziyaretçinin yazdığı hâle bakar; aşağıdaki düzeltmeler sonra gelir.
        $this->asked();

        foreach ($this->form()->inputs() as $input) {
            $value = $this->input($input['name']);

            // Tarayıcı satır sonunu bir karakter sayar ama iki karakter gönderir; sınır ikisinde de aynı olsun.
            if (in_array($input['type'], [FormFieldType::Message, FormFieldType::Address], true) && is_string($value)) {
                $this->merge([$input['name'] => str_replace("\r\n", "\n", $value)]);
            }

            if ($input['type'] === FormFieldType::Url && is_string($value) && preg_match('#^[^\s/:]+\.[^\s:]+$#', $value)) {
                $this->merge([$input['name'] => 'https://'.$value]);
            }
        }
    }

    public function rules(): array
    {
        foreach ($this->asked() as $input) {
            $rules[$input['name']] = [
                $input['required'] ? ($input['type'] === FormFieldType::Checkbox ? 'accepted' : 'required') : 'nullable',
                ...$this->typeRules($input),
            ];

            if ($input['type'] === FormFieldType::Choices) {
                $rules[$input['name'].'.*'] = ['string', Rule::in($input['options'])];
            }

            if ($input['type'] === FormFieldType::File) {
                $rules[$input['name'].'.*'] = ['file', 'max:'.$input['size'] * 1024, 'extensions:'.implode(',', $input['extensions']), 'mimetypes:'.implode(',', Upload::MIME_TYPES)];
            }
        }

        return $rules ?? [];
    }

    /** @return list<mixed> */
    private function typeRules(array $input): array
    {
        $today = SiteTime::now()->toDateString();

        return match ($input['type']) {
            FormFieldType::Checkbox, FormFieldType::Newsletter => [],
            FormFieldType::Select, FormFieldType::Radio => ['string', Rule::in($input['options'])],
            FormFieldType::Choices => ['array'],
            FormFieldType::File => ['array', 'max:'.$input['count']],
            FormFieldType::Email => ['string', 'email', 'max:'.$input['max']],
            FormFieldType::Phone => ['string', 'regex:/^[0-9 +()\-]{7,}$/', 'max:'.$input['max']],
            FormFieldType::Url => ['string', 'url:http,https', 'max:'.$input['max']],
            FormFieldType::Message => ['string', 'max:'.$input['max'], ...($input['required'] ? ['min:10'] : [])],
            FormFieldType::Address => ['string', 'max:'.$input['max']],
            FormFieldType::Number => ['numeric', ...($input['low'] === null ? [] : ['min:'.$input['low']]), ...($input['high'] === null ? [] : ['max:'.$input['high']])],
            FormFieldType::Rating, FormFieldType::Scale => ['integer', 'between:'.$input['low'].','.$input['high']],
            FormFieldType::Date => ['date_format:Y-m-d', ...match ($input['dates']) {
                'gelecek' => ["after_or_equal:$today"], 'gecmis' => ["before_or_equal:$today"], default => [],
            }],
            FormFieldType::Time => ['date_format:H:i'],
            FormFieldType::Quiz => ['bail', 'string', 'max:190', function (string $attribute, mixed $value, Closure $fail) use ($input) {
                if (! in_array(self::plain((string) $value), array_map(self::plain(...), $input['options']), true)) {
                    $fail(__('site.form.quiz'));
                }
            }],
            default => ['string', 'max:'.$input['max'], 'not_regex:/[\r\n]/'],
        };
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            $files = $this->files();

            if (array_sum(array_map(fn (UploadedFile $file) => (int) $file->getSize(), $files)) > Upload::total() * 1024 * 1024) {
                $validator->errors()->add(collect($this->asked())->firstWhere('type', FormFieldType::File)['name'], __('site.form.file_total', ['size' => Upload::total()]));
            }
        }];
    }

    public function attributes(): array
    {
        $labels = array_column($this->form()->inputs(), 'label', 'name');

        return $labels + array_combine(array_map(fn (string $name) => $name.'.*', array_keys($labels)), $labels);
    }

    /** Görünmeyen alanı yalnızca otomatik doldurucular yazar; süreyi formun betiği ekler, betiksiz gönderimde boştur. */
    public function looksAutomatic(): bool
    {
        return $this->filled('web_sitesi') || ($this->filled('form_sure') && (int) $this->input('form_sure') < self::FASTEST);
    }

    /**
     * Yanıtlar, formu okuyacak kurumun dilinde: alan adları ve seçenekler sitenin varsayılan dilindedir.
     *
     * @return list<array{type: FormFieldType, label: string, value: string}>
     */
    public function answers(): array
    {
        $values = $this->validated();
        $default = config('site.default_locale');
        $own = array_column($this->form()->inputs($default), null, 'name');
        $asked = array_filter($this->asked(), fn (array $input) => $input['type'] !== FormFieldType::Quiz
            && ($input['type'] !== FormFieldType::Hidden || filled($values[$input['name']] ?? null)));

        return array_values(array_map(fn (array $input) => [
            'type' => $input['type'],
            'label' => ($own[$input['name']] ?? $input)['label'],
            'value' => $this->answer($input, $own[$input['name']] ?? $input, $values[$input['name']] ?? null, $default),
        ], $asked));
    }

    private function answer(array $input, array $read, mixed $value, string $default): string
    {
        // Dillerdeki seçenek sayısı tutmuyorsa sıra güvenilmez; ziyaretçinin seçtiği yazılır.
        $option = fn (string $chosen) => count($read['options']) === count($input['options'])
            ? $read['options'][(int) array_search($chosen, $input['options'], true)] : $chosen;

        return match (true) {
            in_array($input['type'], [FormFieldType::Checkbox, FormFieldType::Newsletter], true) => __(empty($value) ? 'site.contact.no' : 'site.contact.yes', [], $default),
            blank($value) => '',
            $input['type'] === FormFieldType::File => implode(', ', array_map(Upload::name(...), $value)),
            $input['type'] === FormFieldType::Choices => implode(', ', array_map($option, $value)),
            $input['type']->hasOptions() => $option($value),
            $input['type'] === FormFieldType::Date => Carbon::parse($value)->locale($default)->isoFormat('LL'),
            $input['type'] === FormFieldType::Rating => $value.' / '.$input['high'],
            $input['type'] === FormFieldType::Scale => $value.' ('.$input['low'].'–'.$input['high'].')',
            default => (string) $value,
        };
    }

    /** @return list<UploadedFile> sorulan dosya alanlarına eklenenler */
    public function files(): array
    {
        return collect($this->asked())->where('type', FormFieldType::File)
            ->flatMap(fn (array $input) => array_filter((array) $this->file($input['name']), fn (mixed $file) => $file instanceof UploadedFile))->values()->all();
    }

    public function wantsNewsletter(): bool
    {
        return collect($this->asked())->contains(fn (array $input) => $input['type'] === FormFieldType::Newsletter && $this->boolean($input['name']));
    }

    /** @return list<array> koşulu tutan sorular */
    private function asked(): array
    {
        if ($this->asked === null) {
            $hidden = $this->form()->hidden($this->all());
            $this->asked = array_values(array_filter($this->form()->inputs(), fn (array $input) => ! in_array($input['name'], $hidden, true)));
        }

        return $this->asked;
    }

    private static function plain(string $text): string
    {
        return Str::lower(Str::ascii(trim($text))) ?: trim($text);
    }

    private function form(): Form
    {
        return $this->route('form');
    }

    protected function getRedirectUrl(): string
    {
        return parent::getRedirectUrl().'#form-'.$this->form()->id;
    }
}
