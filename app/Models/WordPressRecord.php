<?php

namespace App\Models;

use A17\Twill\Models\File;
use A17\Twill\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Eski sitedeki bir kayıt ve yeni sitedeki karşılığı. Karşılık aktarımdan sonra da kalır:
 * sonradan alınan ikinci dosyada yalnızca yeni içerikler aktarılır.
 */
class WordPressRecord extends Model
{
    public const WAITING = 'bekliyor';

    /** Sayfa açıldı, metni henüz yazılmadı. */
    public const OPENED = 'acildi';

    public const DONE = 'aktarildi';

    public const SKIPPED = 'atlandi';

    public const FAILED = 'hata';

    private const TARGETS = ['pages' => Page::class, 'articles' => Article::class, 'entries' => Entry::class, 'forms' => Form::class, 'medias' => Media::class, 'files' => File::class];

    public $timestamps = false;

    protected $table = 'wordpress_records';

    protected $guarded = [];

    protected $casts = ['data' => 'array'];

    public function target(): ?Model
    {
        $class = self::TARGETS[$this->target_type] ?? null;

        // Panelde çöpe atılan kayıt bilerek atılmıştır; yeniden aktarılmaz.
        return $class === null ? null : $class::withTrashed()->find($this->target_id);
    }

    public function done(Model $target, ?string $note = null): void
    {
        $this->finish(self::DONE, $note, ['target_type' => $target->getTable() === config('twill.medias_table', 'twill_medias') ? 'medias'
            : ($target->getTable() === config('twill.files_table', 'twill_files') ? 'files' : $target->getTable()), 'target_id' => $target->getKey()]);
    }

    public function finish(string $status, ?string $note = null, array $more = []): void
    {
        $this->remark($note);
        $this->forceFill(['status' => $status] + $more)->save();
    }

    /** Aktarılamayan veya değişen ayrıntı; raporda görünür. */
    public function remark(?string $note): void
    {
        if ($note !== null && ! str_contains((string) $this->note, $note)) {
            $this->note = Str::limit(trim($this->note."\n".$note), 3000);
        }
    }
}
