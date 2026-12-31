<?php

namespace App\Repositories;

use A17\Twill\Models\Contracts\TwillModelContract;
use A17\Twill\Repositories\BlockRepository as TwillBlockRepository;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class BlockRepository extends TwillBlockRepository
{
    /**
     * Twill belge bağını eski kayıt numarasıyla ekleyip veritabanı hatası verir, aynı belgeyi
     * iki dilde kullanan bloğun da yalnızca son dilini alır. Bağlar satır satır kopyalanır.
     */
    public function afterDuplicateHandleFiles(TwillModelContract $object, TwillModelContract $newObject): void
    {
        $table = config('twill.fileables_table', 'twill_fileables');
        $rows = DB::table($table)->where(['fileable_type' => $object->getMorphClass(), 'fileable_id' => $object->getKey()])->orderBy('id')->get();

        DB::table($table)->insert($rows->map(fn (object $row) => ['fileable_id' => $newObject->getKey()] + Arr::except((array) $row, 'id'))->all());
    }
}
