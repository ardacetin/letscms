<?php

namespace App\Models\Concerns;

use App\Entries\Types;

/** Sürükleyerek sıralama yalnızca sırayı yazar; kaydın tarihini ve açık düzenleme formlarını etkilemez. */
trait KeepsOrder
{
    public static function setNewOrder($ids, $startOrder = 1): void
    {
        foreach (array_values((array) $ids) as $index => $id) {
            static::query()->toBase()->where('id', (int) $id)->update(['position' => $startOrder + $index]);
        }

        app(Types::class)->forget();
    }
}
