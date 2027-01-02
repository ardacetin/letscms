<?php

namespace App\Models;

use A17\Twill\Models\Behaviors\HasRevisions;
use A17\Twill\Models\Model;
use App\Enums\FormFieldType;
use App\Forms\Condition;
use App\Forms\Upload;
use App\Newsletter\Newsletter;
use App\Panel\TracksEdits;
use App\Support\SiteTime;
use App\Support\SiteUrls;
use Illuminate\Support\Facades\DB;

/** Panelden kurulan form. Yanıtlar alıcılara e-postayla gider ve panelde saklanır (App\Forms\Entries). */
class Form extends Model
{
    use HasRevisions;
    use TracksEdits;

    public const MAX_FIELDS = 60;

    public const TEXTS = ['heading', 'intro', 'button', 'success', 'error', 'closed', 'subject', 'reply_subject', 'reply_text'];

    public const OPTIONS = ['success_page', 'opens_at', 'closes_at', 'max_submissions', 'reply_enabled', 'no_store'];

    protected $fillable = ['published', 'title', 'fields', 'texts', 'recipients', 'options'];

    protected $casts = ['fields' => 'array', 'texts' => 'array', 'options' => 'array', 'submissions' => 'integer'];

    /** Yazılmamış metinlerin yerine dil dosyasındaki karşılığı geçer. */
    public function text(string $name): string
    {
        return trim((string) ($this->texts[$name][app()->getLocale()] ?? '')) ?: ($name === 'intro' ? '' : __("site.contact.$name"));
    }

    public function option(string $name): mixed
    {
        return $this->options[$name] ?? null;
    }

    /**
     * Geçerli dilde gösterilecek satırlar: sorular, ara başlıklar ve adımlar. "name" sorunun kimliğinden
     * üretilir; form açıkken soruların sırası değişirse yanıtlar başka soruya kaymaz.
     *
     * @return list<array{name: string, page: ?string, type: FormFieldType, label: string, help: string, required: bool, max: int, options: list<string>, when: ?array{field: string, rule: string, values: list<string>}, ...}>
     */
    public function rows(?string $locale = null): array
    {
        $locale ??= app()->getLocale();
        $default = config('site.default_locale');
        $lines = fn (mixed $text) => collect(preg_split('/\R/u', (string) $text))->map(trim(...))->filter(fn (string $line) => $line !== '')->unique()->values()->all();
        $page = null;
        $known = [];

        foreach (array_values($this->fields ?? []) as $index => $field) {
            $name = 'alan_'.(ctype_digit((string) ($field['id'] ?? '')) ? $field['id'] : $index + 1);
            $type = FormFieldType::tryFrom($field['type'] ?? '') ?? FormFieldType::Text;
            $written = fn (string $key) => (string) (($field[$key][$locale] ?? '') ?: ($field[$key][$default] ?? ''));
            $label = (string) (($field['label'][$locale] ?? '') ?: self::knownLabel((string) ($field['label'][$default] ?? ''), $default, $locale));

            // Bağlı bir bülten servisi yokken alınan onayın karşılığı olmaz.
            if ($label === '' || ($type === FormFieldType::Newsletter && ! app(Newsletter::class)->enabled())) {
                continue;
            }

            $page = $type === FormFieldType::Page ? $name : $page;
            $known[(string) ($field['id'] ?? '')] = $row = [
                'name' => $name,
                'page' => $type === FormFieldType::Page ? null : $page,
                'type' => $type,
                'label' => $label,
                'help' => (string) ($field['help'][$locale] ?? ''),
                'placeholder' => (string) ($field['placeholder'][$locale] ?? ''),
                'required' => $type === FormFieldType::Quiz || (($field['required'] ?? false) && ! in_array($type, [FormFieldType::Hidden, FormFieldType::Newsletter], true)),
                'half' => ($field['width'] ?? '') === 'yarim' && ! $type->isLayout(),
                'max' => min((int) ($field['max'] ?? 0) ?: $type->maxLength(), $type->maxLength()),
                'options' => $lines($written('choices')),
                'own' => $lines($field['choices'][$default] ?? ''),
                'low' => match (true) {
                    // Türü değişen soruda gizli kalan eski değer sayılmaz; puan hep 1'den başlar.
                    $type === FormFieldType::Rating => 1,
                    is_numeric($field['low'] ?? null) => (int) $field['low'],
                    default => $type === FormFieldType::Scale ? 0 : null,
                },
                'high' => is_numeric($field['high'] ?? null) ? (int) $field['high'] : match ($type) {
                    FormFieldType::Rating => 5, FormFieldType::Scale => 10, default => null,
                },
                'ends' => [$written('low_label'), $written('high_label')],
                'dates' => (string) ($field['dates'] ?? ''),
                'extensions' => $type === FormFieldType::File ? Upload::extensions((string) ($field['file_kind'] ?? '')) : [],
                'size' => Upload::limit((int) ($field['file_size'] ?? 0) ?: 5),
                'count' => max(1, (int) ($field['file_count'] ?? 1)),
                'param' => (string) ($field['param'] ?? ''),
                'when' => $this->condition($field, $known, $lines),
            ];
            $rows[] = $row;
        }

        return $rows ?? [];
    }

    /** @return list<array> yalnızca yanıtlanan satırlar */
    public function inputs(?string $locale = null): array
    {
        return array_values(array_filter($this->rows($locale), fn (array $row) => ! $row['type']->isLayout()));
    }

    /**
     * Formun adımları. Adım satırı yoksa tek adımdır; ilk satır adımsa ilk adımın adı olur.
     *
     * @return list<array{name: ?string, title: string, help: string, when: ?array, rows: list<array>}>
     */
    public function pages(): array
    {
        $pages = [['name' => null, 'title' => '', 'help' => '', 'when' => null, 'rows' => []]];

        foreach ($this->rows() as $row) {
            if ($row['type'] === FormFieldType::Page) {
                $pages[] = ['name' => $row['name'], 'title' => $row['label'], 'help' => $row['help'], 'when' => $row['when'], 'rows' => []];
            } else {
                $pages[array_key_last($pages)]['rows'][] = $row;
            }
        }

        return array_values(array_filter($pages, fn (array $page) => $page['rows'] !== []));
    }

    /** Seçenekler, yanıtın verildiği dildeki karşılığıyla karşılaştırılır. */
    private function condition(array $field, array $known, callable $lines): ?array
    {
        $source = $known[(string) ($field['when_field'] ?? '')] ?? null;

        if ($source === null || $source['type']->isLayout()) {
            return null;
        }

        return ['field' => $source['name'], 'rule' => (string) ($field['when_rule'] ?? '') ?: 'esit', 'values' => array_map(function (string $value) use ($source) {
            $index = array_search($value, $source['own'], true);

            return $index !== false && count($source['own']) === count($source['options']) ? $source['options'][$index] : $value;
        }, $lines($field['when_value'] ?? ''))];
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

    /** Tarih aralığı ve gönderim sınırı. */
    public function isOpen(): bool
    {
        $now = SiteTime::now();
        [$opens, $closes] = [SiteTime::local($this->option('opens_at')), SiteTime::local($this->option('closes_at'))];
        $limit = (int) $this->option('max_submissions');

        return ($opens === null || $opens <= $now) && ($closes === null || $closes > $now) && ($limit === 0 || $this->submissions < $limit);
    }

    /** Sınırlı formda yeri gönderimden önce ayırır; aynı anda gelenler sınırı aşamaz. Formun düzenlenme kaydına dokunmaz. */
    public function reserveSubmission(): bool
    {
        $limit = (int) $this->option('max_submissions');

        return DB::table($this->getTable())->where('id', $this->id)->when($limit > 0, fn ($query) => $query->where('submissions', '<', $limit))->increment('submissions') === 1;
    }

    /** Gönderim kuruma ulaşmadıysa ayrılan yer geri verilir. */
    public function releaseSubmission(): void
    {
        DB::table($this->getTable())->where('id', $this->id)->where('submissions', '>', 0)->decrement('submissions');
    }

    /** Gönderimden sonra açılacak sayfa; yayında değilse form kendi başarı metnini gösterir. */
    public function successUrl(): ?string
    {
        $page = Page::query()->where('published', true)->find((int) $this->option('success_page'));

        return $page === null ? null : app(SiteUrls::class)->page($page, app()->getLocale());
    }

    /** @return list<string> gönderilen değerlere göre gizli kalan satırlar */
    public function hidden(array $values): array
    {
        return Condition::hidden($this->rows(), $values);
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
