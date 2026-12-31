<?php

namespace App\Repositories\Concerns;

use App\Panel\EditGuard;
use App\Webhook\Outbox;
use Illuminate\Database\Eloquent\Builder;

/** Twill toplu işlemlerde model olayı üretmez; değişen kayıtlar burada işaretlenir. */
trait TracksBulkEdits
{
    public function updateBasic(int|string|null|array $id, array $values, array $scopes = []): bool
    {
        if (is_array($id)) {
            $this->track($this->model->newQuery()->whereIn('id', $id));
        }

        return parent::updateBasic($id, $values, $scopes);
    }

    public function bulkRestore(array $ids): bool
    {
        $this->track($this->model::withTrashed()->whereIn('id', $ids));

        return parent::bulkRestore($ids);
    }

    private function track(Builder $records): void
    {
        $records->get()->each(function ($record) {
            app(Outbox::class)->content($record);
            EditGuard::touch($record->getTable().':'.$record->getKey());
        });
    }
}
