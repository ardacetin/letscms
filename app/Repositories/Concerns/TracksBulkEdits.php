<?php

namespace App\Repositories\Concerns;

use App\Models\Article;
use App\Models\Entry;
use App\Models\Page;
use App\Panel\EditGuard;
use App\Webhook\Outbox;
use Illuminate\Support\Facades\DB;

/** Twill toplu işlemlerde model olayı üretmez; değişen kayıtlar burada işaretlenir. */
trait TracksBulkEdits
{
    public function updateBasic(int|string|null|array $id, array $values, array $scopes = []): bool
    {
        if (is_array($id)) {
            $this->model->newQuery()->whereIn('id', $id)->get()->each(function ($record) {
                $record instanceof Page || $record instanceof Article || $record instanceof Entry ? app(Outbox::class)->content($record) : null;
                EditGuard::touch($record->getTable().':'.$record->getKey());
            });
        }

        return parent::updateBasic($id, $values, $scopes);
    }

    /** Tek tek geri alınır; toplu sorgu silinirken kapatılan adresleri geri getirmez. */
    public function bulkRestore(array $ids): bool
    {
        return DB::transaction(fn () => collect($ids)->every(fn (int|string $id) => $this->restore($id)));
    }
}
